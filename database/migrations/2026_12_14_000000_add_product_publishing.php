<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('publication', 12)->default('published')->index();
            $table->string('sku', 80)->nullable()->unique();
            $table->string('brand', 100)->nullable();
            $table->string('seo_title', 160)->nullable();
            $table->string('seo_description', 320)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['sku']);
            $table->dropIndex(['publication']);
            $table->dropColumn(['publication', 'sku', 'brand', 'seo_title', 'seo_description']);
        });
    }
};
