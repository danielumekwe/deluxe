<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('type')->index()->comment('merchant or rider');
            $table->foreignId('merchant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('rider_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->unsignedInteger('parcel_count')->default(0);
            $table->string('method')->nullable();
            $table->string('status')->default('pending')->index();
            $table->string('transaction_ref')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('parcels', function (Blueprint $table) {
            $table->id();
            $table->string('tracking_code')->unique();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('rider_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('merchant_reference')->nullable();
            $table->string('pickup_address')->nullable();
            $table->string('recipient_name');
            $table->string('recipient_phone');
            $table->string('recipient_email')->nullable();
            $table->string('recipient_address');
            $table->string('recipient_city')->nullable();
            $table->string('category')->default('package');
            $table->decimal('weight', 8, 2)->default(1);
            $table->text('description')->nullable();
            $table->decimal('cod_amount', 12, 2)->default(0);
            $table->decimal('delivery_charge', 10, 2)->default(0);
            $table->decimal('rider_commission', 10, 2)->nullable();
            $table->string('status')->default('pending')->index();
            $table->timestamp('delivered_at')->nullable();
            $table->foreignId('merchant_payout_id')->nullable()->constrained('payouts')->nullOnDelete();
            $table->foreignId('rider_payout_id')->nullable()->constrained('payouts')->nullOnDelete();
            $table->timestamps();

            $table->index(['merchant_id', 'status']);
            $table->index(['branch_id', 'status']);
            $table->index(['rider_id', 'status']);
        });

        Schema::create('parcel_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parcel_id')->constrained()->cascadeOnDelete();
            $table->string('status');
            $table->string('title');
            $table->string('location')->nullable();
            $table->text('note')->nullable();
            $table->boolean('is_public')->default(true);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
        });

        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parcel_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('channel');
            $table->string('recipient');
            $table->text('message');
            $table->string('status')->default('sent');
            $table->timestamps();
        });

        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('subject');
            $table->text('message');
            $table->boolean('is_resolved')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiries');
        Schema::dropIfExists('notification_logs');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('parcel_events');
        Schema::dropIfExists('parcels');
        Schema::dropIfExists('payouts');
    }
};
