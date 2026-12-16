<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->enum('category', ['frame', 'lens_stock', 'lens_order', 'softlens', 'liquid', 'accessory'])->index();
            $table->string('supplier_code', 60)->nullable()->index();
            $table->string('name');
            $table->string('brand')->nullable();
            $table->string('variant')->nullable();
            $table->string('sph', 16)->nullable();
            $table->string('cyl', 16)->nullable();
            $table->unsignedBigInteger('hpp_price')->default(0); // Hanya Owner
            $table->unsignedBigInteger('patokan_price')->default(0); // Harga patokan minimal
            $table->unsignedBigInteger('sell_price')->default(0); // Harga jual standar
            $table->string('cipher_code', 20)->nullable(); // Kode rudiyantox untuk tag fisik
            $table->unsignedInteger('min_stock')->default(2);
            $table->date('expired_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
