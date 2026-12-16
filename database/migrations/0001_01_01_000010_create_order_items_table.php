<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('item_name');
            $table->string('item_category', 30);
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('hpp_price')->default(0);
            $table->unsignedBigInteger('patokan_price')->default(0);
            $table->unsignedBigInteger('deal_price')->default(0);
            $table->bigInteger('nego_surplus')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
