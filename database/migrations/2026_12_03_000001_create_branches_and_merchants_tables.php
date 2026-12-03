<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 10)->unique();
            $table->string('city')->nullable();
            $table->string('address')->nullable();
            $table->string('phone')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('merchants', function (Blueprint $table) {
            $table->id();
            $table->string('business_name');
            $table->string('contact_name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('delivery_charge', 10, 2)->nullable()->comment('Overrides the default base charge');
            $table->string('payout_method')->default('bank');
            $table->text('payout_details')->nullable();
            $table->boolean('notify_email')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('merchant')->index()->after('password');
            $table->string('phone')->nullable()->after('email');
            $table->foreignId('branch_id')->nullable()->after('role')->constrained()->nullOnDelete();
            $table->foreignId('merchant_id')->nullable()->after('branch_id')->constrained()->cascadeOnDelete();
            $table->string('commission_type')->nullable()->after('merchant_id')->comment('Riders: flat or percent');
            $table->decimal('commission_value', 10, 2)->nullable()->after('commission_type');
            $table->json('dashboard_widgets')->nullable();
            $table->boolean('is_active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
            $table->dropConstrainedForeignId('merchant_id');
            $table->dropColumn(['role', 'phone', 'commission_type', 'commission_value', 'dashboard_widgets', 'is_active']);
        });
        Schema::dropIfExists('merchants');
        Schema::dropIfExists('branches');
    }
};
