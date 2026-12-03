<?php

namespace Tests\Feature\Communication;

use App\Enums\Role;
use App\Models\ChatConversation;
use App\Models\Setting;
use App\Models\User;
use App\Support\ChatAvailability;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LiveChatTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::set(['chat_enabled' => '1', 'chat_availability' => 'online', 'chat_require_name' => '1', 'chat_require_email' => '0']);
        $this->admin = User::create(['name' => 'Grace Agent', 'email' => 'admin@t.test', 'password' => 'password', 'role' => Role::Admin]);
    }

    private function start(array $data = [], string $ip = '10.0.0.1'): array
    {
        $res = $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->postJson('/chat/start', ['name' => 'Ada', 'message' => 'Where is my parcel?', ...$data]);
        $res->assertCreated();

        return $res->json();
    }

    public function test_guest_starts_conversation_and_only_the_token_hash_is_stored(): void
    {
        $data = $this->start(['email' => 'ada@example.com']);

        $this->assertSame(48, strlen($data['token']));
        $c = ChatConversation::sole();
        $this->assertSame(hash('sha256', $data['token']), $c->token_hash);
        $this->assertDatabaseMissing('chat_conversations', ['token_hash' => $data['token']]);
        $this->assertSame('new', $c->status);
        $this->assertSame(1, $c->admin_unread);
        $this->assertSame(['customer', 'system'], collect($data['messages'])->pluck('from')->all());
        $this->assertArrayNotHasKey('token_hash', $data);
    }

    public function test_conversations_are_private_to_their_token(): void
    {
        $a = $this->start();
        $b = $this->start(['name' => 'Bola', 'message' => 'Secret B'], '10.0.0.2');

        $mine = $this->getJson('/chat/messages', ['X-Chat-Token' => $a['token']])->assertOk()->json('messages');
        $this->assertNotContains('Secret B', collect($mine)->pluck('body'));

        $this->getJson('/chat/messages')->assertNotFound();
        $this->getJson('/chat/messages', ['X-Chat-Token' => str_repeat('x', 48)])->assertNotFound();
        $this->postJson('/chat/messages', ['message' => 'hi'], ['X-Chat-Token' => 'short'])->assertNotFound();
    }

    public function test_validation_required_fields_and_honeypot(): void
    {
        $attempt = function (array $data) {
            static $ip = 20;

            return $this->withServerVariables(['REMOTE_ADDR' => '10.1.0.'.$ip++])->postJson('/chat/start', $data);
        };
        $attempt(['message' => 'Hi'])->assertJsonValidationErrors('name');
        Setting::set(['chat_require_email' => '1']);
        $attempt(['name' => 'A', 'message' => 'Hi', 'email' => 'bad'])->assertJsonValidationErrors('email');
        $attempt(['name' => 'A', 'email' => 'a@b.co', 'message' => 'Buy now', 'website' => 'http://spam'])->assertJsonValidationErrors('message');
        $attempt(['name' => 'A', 'email' => 'a@b.co', 'message' => 'http://a http://b http://c http://d'])->assertJsonValidationErrors('message');
        $attempt(['name' => 'A', 'email' => 'a@b.co', 'message' => str_repeat('x', 2001)])->assertJsonValidationErrors('message');
        $this->assertSame(0, ChatConversation::count());
    }

    public function test_starting_conversations_is_rate_limited(): void
    {
        RateLimiter::clear('chat-start:10.9.9.9');
        for ($i = 0; $i < 3; $i++) {
            $this->start([], '10.9.9.9');
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.9.9.9'])->postJson('/chat/start', ['name' => 'A', 'message' => 'again'])->assertStatus(429);
    }

    public function test_admin_reply_reaches_customer_and_unread_counts_update(): void
    {
        $chat = $this->start();
        $c = ChatConversation::sole();

        $this->actingAs($this->admin)->getJson('/admin/communication/chat/unread')->assertJson(['count' => 1]);
        $this->actingAs($this->admin)->get("/admin/communication/chat/{$c->id}")->assertOk()->assertSee('Where is my parcel?');
        $this->assertSame(0, $c->fresh()->admin_unread);
        $this->assertSame('open', $c->fresh()->status);

        $this->actingAs($this->admin)->postJson("/admin/communication/chat/{$c->id}/reply", ['body' => 'On its way <b>today</b>'])->assertOk();
        $this->assertSame('waiting', $c->fresh()->status);

        $this->app['auth']->forgetGuards();
        $poll = $this->getJson('/chat/messages?after=0', ['X-Chat-Token' => $chat['token']])->assertOk();
        $this->assertSame(1, $poll->json('unread'));
        $reply = collect($poll->json('messages'))->firstWhere('from', 'agent');
        $this->assertSame('On its way <b>today</b>', $reply['body']); // escaped by the widget (textContent)
        $this->assertSame('Grace', $reply['name']);

        $this->getJson('/chat/messages?open=1', ['X-Chat-Token' => $chat['token']]);
        $this->assertSame(0, $c->fresh()->customer_unread);

        $this->postJson('/chat/messages', ['message' => 'Thanks!'], ['X-Chat-Token' => $chat['token']])->assertOk();
        $this->assertSame('open', $c->fresh()->status);
        $this->postJson('/chat/messages', ['message' => 'Thanks!'], ['X-Chat-Token' => $chat['token']])->assertJsonValidationErrors('message');
    }

    public function test_resolve_reopen_search_and_delete(): void
    {
        $this->start(['name' => 'Chidi', 'message' => 'Damaged box']);
        $c = ChatConversation::sole();

        $this->actingAs($this->admin)->get('/admin/communication/chat?q=Damaged')->assertSee('Chidi');
        $this->actingAs($this->admin)->get('/admin/communication/chat?q=nothing-here')->assertDontSee('Chidi');

        $this->actingAs($this->admin)->delete("/admin/communication/chat/{$c->id}")->assertSessionHas('error');
        $this->actingAs($this->admin)->patch("/admin/communication/chat/{$c->id}/status", ['status' => 'resolved']);
        $this->assertSame('resolved', $c->fresh()->status);
        $this->actingAs($this->admin)->get('/admin/communication/chat?status=resolved')->assertSee('Chidi');
        $this->actingAs($this->admin)->get('/admin/communication/chat?status=open')->assertDontSee('Chidi');

        $this->actingAs($this->admin)->patch("/admin/communication/chat/{$c->id}/status", ['status' => 'open']);
        $this->assertSame('open', $c->fresh()->status);
        $this->actingAs($this->admin)->patch("/admin/communication/chat/{$c->id}/status", ['status' => 'resolved']);
        $this->actingAs($this->admin)->delete("/admin/communication/chat/{$c->id}")->assertRedirect('/admin/communication/chat');
        $this->assertSame(0, ChatConversation::count());
    }

    public function test_offline_hours_widget_and_disabled_chat(): void
    {
        Setting::set(['chat_availability' => 'offline', 'chat_offline_message' => 'We are closed now.']);
        $this->get('/')->assertSee('data-chat-widget', false)->assertSee('We are closed now.');
        $data = $this->start();
        $this->assertFalse($data['online']);
        $this->assertSame('We are closed now.', collect($data['messages'])->firstWhere('from', 'system')['body']);

        Setting::set(['chat_enabled' => '0']);
        $this->get('/')->assertDontSee('data-chat-widget', false);
        $this->postJson('/chat/start', ['name' => 'A', 'message' => 'x'])->assertNotFound();
        $this->getJson('/chat/messages', ['X-Chat-Token' => $data['token']])->assertNotFound();
    }

    public function test_working_hours_follow_days_and_timezone(): void
    {
        Setting::set(['chat_availability' => 'hours', 'chat_days' => [1, 2, 3, 4, 5], 'chat_open_time' => '08:00', 'chat_close_time' => '18:00', 'chat_timezone' => 'Africa/Lagos']);
        // 2026-12-07 is a Monday. 08:30 UTC = 09:30 Lagos.
        $this->assertTrue(ChatAvailability::online(Carbon::parse('2026-12-07 08:30', 'UTC')));
        $this->assertFalse(ChatAvailability::online(Carbon::parse('2026-12-07 17:30', 'UTC')));
        $this->assertFalse(ChatAvailability::online(Carbon::parse('2026-12-06 10:00', 'UTC'))); // Sunday
    }

    public function test_prune_removes_old_resolved_conversations_only(): void
    {
        Setting::set(['chat_retention_days' => '30']);
        $this->start();
        $this->start(['name' => 'B'], '10.0.0.3');
        [$old, $recent] = ChatConversation::orderBy('id')->get()->all();
        $old->update(['status' => 'resolved', 'last_message_at' => now()->subDays(40)]);
        $recent->update(['status' => 'open', 'last_message_at' => now()->subDays(40)]);

        $this->artisan('chat:prune')->assertSuccessful();
        $this->assertModelMissing($old);
        $this->assertModelExists($recent);
        $this->assertDatabaseMissing('chat_messages', ['chat_conversation_id' => $old->id]);
    }

    public function test_non_admins_cannot_read_the_inbox(): void
    {
        $this->start();
        $c = ChatConversation::sole();
        $merchant = User::create(['name' => 'M', 'email' => 'm@t.test', 'password' => 'password', 'role' => Role::Merchant]);
        $this->actingAs($merchant)->get("/admin/communication/chat/{$c->id}")->assertForbidden();
        $this->actingAs($merchant)->getJson("/admin/communication/chat/{$c->id}/poll")->assertForbidden();
    }
}
