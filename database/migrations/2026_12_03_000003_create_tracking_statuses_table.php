<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracking_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description')->nullable();
            $table->boolean('is_public')->default(true)->comment('Shown on the public tracking page');
            $table->boolean('notify_customer')->default(false)->comment('Send SMS/email when recorded');
            $table->boolean('rider_can_use')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        $defaults = [
            // name, public, notify, rider
            ['Departed origin airport', true, false, false],
            ['Arrived at destination airport', true, false, false],
            ['Departed origin port', true, false, false],
            ['Arrived at destination port', true, false, false],
            ['Customs clearance in progress', true, true, false],
            ['Cleared customs', true, true, false],
            ['Held at customs', true, true, false],
            ['Received at warehouse', true, false, false],
            ['Address issue, contacting customer', true, true, true],
            ['Customer not reachable', true, true, true],
            ['Delivery rescheduled at customer request', true, true, true],
            ['Delayed by weather', true, true, true],
            ['Damaged packaging, inspected', false, false, false],
        ];
        DB::table('tracking_statuses')->insert(array_map(fn ($d, $i) => [
            'name' => $d[0], 'is_public' => $d[1], 'notify_customer' => $d[2], 'rider_can_use' => $d[3],
            'is_active' => true, 'sort_order' => $i, 'created_at' => $now, 'updated_at' => $now,
        ], $defaults, array_keys($defaults)));
    }

    public function down(): void
    {
        Schema::dropIfExists('tracking_statuses');
    }
};
