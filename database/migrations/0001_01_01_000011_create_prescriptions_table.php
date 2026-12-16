<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('od_sph', 16)->nullable();
            $table->string('od_cyl', 16)->nullable();
            $table->string('od_axis', 16)->nullable();
            $table->string('od_add', 16)->nullable();
            $table->string('os_sph', 16)->nullable();
            $table->string('os_cyl', 16)->nullable();
            $table->string('os_axis', 16)->nullable();
            $table->string('os_add', 16)->nullable();
            $table->string('pd', 24)->nullable();
            $table->string('prisma', 32)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescriptions');
    }
};
