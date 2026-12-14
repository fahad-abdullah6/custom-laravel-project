<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('discount_paisa')->default(0);
            $table->unsignedBigInteger('refunded_paisa')->default(0);
            $table->string('refund_reference')->nullable();
            $table->timestamp('returned_at')->nullable();
        });
        Schema::create('order_history', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->index();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action');
            $table->text('details');
            $table->timestamp('created_at');
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('order_history');
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['notes', 'discount_paisa', 'refunded_paisa', 'refund_reference', 'returned_at']));
    }
};
