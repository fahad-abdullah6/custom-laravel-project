<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checkout_drafts', function (Blueprint $table) {
            $table->id();
            $table->uuid('token')->unique();
            $table->string('customer')->nullable();
            $table->string('phone', 20)->nullable();
            $table->text('address')->nullable();
            $table->json('items')->nullable();
            $table->string('status')->default('open')->index();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkout_drafts');
    }
};
