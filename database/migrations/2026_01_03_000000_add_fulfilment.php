<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->string('payment_method')->default('cod');
            $t->string('payment_status')->default('unpaid');
            $t->string('email')->nullable();
            $t->string('city')->nullable();
            $t->string('booking_status')->default('unbooked');
            $t->string('tracking_code')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['payment_method', 'payment_status', 'email', 'city', 'booking_status', 'tracking_code']));
    }
};
