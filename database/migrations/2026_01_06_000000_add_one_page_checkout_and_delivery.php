<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'one_page_checkout')) {
                $table->boolean('one_page_checkout')->default(false);
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'delivery_area')) {
                $table->string('delivery_area', 32)->nullable();
            }
            if (! Schema::hasColumn('orders', 'delivery_charge_paisa')) {
                $table->unsignedInteger('delivery_charge_paisa')->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'one_page_checkout')) {
                $table->dropColumn('one_page_checkout');
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            $cols = array_filter(['delivery_area', 'delivery_charge_paisa'], fn ($c) => Schema::hasColumn('orders', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
