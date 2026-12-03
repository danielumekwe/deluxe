<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Message templates as approved in WhatsApp Manager (synced or entered by the admin).
        Schema::create('whatsapp_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 512);
            $table->string('language', 15);
            $table->string('category', 30)->nullable();
            $table->string('status', 30)->default('UNKNOWN')->comment('APPROVED, PENDING, REJECTED, PAUSED, DISABLED, UNKNOWN');
            $table->text('body')->nullable()->comment('Body text with {{1}} placeholders, for preview only');
            $table->unsignedTinyInteger('parameter_count')->default(0);
            $table->string('unsupported_reason')->nullable()->comment('Set when the template needs header/button parameters this app does not send');
            $table->string('source', 10)->default('synced')->comment('synced or manual');
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
            $table->unique(['name', 'language']);
        });

        Schema::table('notification_templates', function (Blueprint $table) {
            $table->boolean('whatsapp_enabled')->default(false)->after('sms_enabled');
            $table->foreignId('whatsapp_template_id')->nullable()->after('sms_body')->constrained('whatsapp_templates')->nullOnDelete();
            $table->json('whatsapp_parameters')->nullable()->after('whatsapp_template_id')->comment('Variable name for each {{n}} body parameter');
        });

        Schema::table('notification_logs', function (Blueprint $table) {
            $table->timestamp('delivered_at')->nullable()->after('sent_at');
            $table->index(['provider', 'provider_message_id']);
        });
    }

    public function down(): void
    {
        Schema::table('notification_logs', function (Blueprint $table) {
            $table->dropIndex(['provider', 'provider_message_id']);
            $table->dropColumn('delivered_at');
        });
        Schema::table('notification_templates', function (Blueprint $table) {
            $table->dropConstrainedForeignId('whatsapp_template_id');
            $table->dropColumn(['whatsapp_enabled', 'whatsapp_parameters']);
        });
        Schema::dropIfExists('whatsapp_templates');
    }
};
