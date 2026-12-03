<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Who changed which integration setting (field names only, never values).
        Schema::create('integration_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('section', 40)->index();
            $table->string('action', 40);
            $table->json('changes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        // Extend the existing notification log into the communication log.
        Schema::table('notification_logs', function (Blueprint $table) {
            $table->string('event', 60)->nullable()->after('channel')->index();
            $table->string('provider', 40)->nullable()->after('event');
            $table->string('provider_message_id')->nullable()->after('provider');
            $table->string('subject')->nullable()->after('recipient');
            $table->unsignedTinyInteger('attempts')->default(0)->after('status');
            $table->text('error')->nullable()->after('attempts');
            $table->text('response')->nullable()->after('error');
            $table->string('dedupe_key', 64)->nullable()->unique()->after('response');
            $table->timestamp('sent_at')->nullable();
            $table->index(['channel', 'status']);
            $table->index('created_at');
        });
        Schema::table('notification_logs', function (Blueprint $table) {
            $table->text('message')->nullable()->change();
        });

        Schema::create('notification_templates', function (Blueprint $table) {
            $table->id();
            $table->string('event', 60)->unique();
            $table->boolean('email_enabled')->default(true);
            $table->boolean('sms_enabled')->default(true);
            $table->string('recipients', 20)->default('recipient')->comment('recipient, sender or both');
            $table->string('email_subject');
            $table->text('email_body');
            $table->text('sms_body');
            $table->timestamps();
        });

        Schema::create('chat_conversations', function (Blueprint $table) {
            $table->id();
            $table->char('token_hash', 64)->unique()->comment('sha256 of the guest token; the token itself is never stored');
            $table->string('status', 20)->default('new')->index();
            $table->string('name', 100)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->unsignedInteger('admin_unread')->default(0);
            $table->unsignedInteger('customer_unread')->default(0);
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamp('resolved_at')->nullable();
            $table->string('ip_address', 45)->nullable()->index();
            $table->string('user_agent')->nullable();
            $table->string('page_url')->nullable();
            $table->timestamps();
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_conversation_id')->constrained()->cascadeOnDelete();
            $table->string('sender', 10)->comment('customer, agent or system');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['chat_conversation_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_conversations');
        Schema::dropIfExists('notification_templates');
        Schema::table('notification_logs', function (Blueprint $table) {
            $table->dropIndex(['channel', 'status']);
            $table->dropIndex(['created_at']);
            $table->dropUnique(['dedupe_key']);
            $table->dropIndex(['event']);
            $table->dropColumn(['event', 'provider', 'provider_message_id', 'subject', 'attempts', 'error', 'response', 'dedupe_key', 'sent_at']);
        });
        Schema::dropIfExists('integration_audits');
    }
};
