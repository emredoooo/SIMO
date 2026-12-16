<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no', 40)->unique();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('cashier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('examiner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('facet_worker_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('freelance_sales_id')->nullable()->constrained('freelance_sales')->nullOnDelete();

            $table->enum('order_status', ['lab_order', 'facet_process', 'ready', 'completed', 'cancelled'])->default('facet_process')->index();
            $table->enum('payment_scheme', ['full', 'dp', 'installment_special'])->default('dp');
            $table->enum('payment_status', ['unpaid', 'partial', 'paid'])->default('partial')->index();

            $table->unsignedBigInteger('subtotal_patokan')->default(0);
            $table->unsignedBigInteger('subtotal_deal')->default(0);
            $table->enum('discount_type', ['none', 'percent', 'nominal_rp', 'package'])->default('none');
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('total_deal')->default(0);
            $table->unsignedBigInteger('total_hpp')->default(0);
            $table->bigInteger('nego_surplus')->default(0); // Kelebihan jual di atas harga patokan
            $table->unsignedBigInteger('paid_amount')->default(0);

            $table->unsignedBigInteger('sales_commission_amount')->default(0);
            $table->unsignedBigInteger('exam_commission_amount')->default(0);
            $table->unsignedBigInteger('facet_commission_amount')->default(0);
            $table->boolean('sales_notified_wa')->default(false);

            $table->date('estimated_ready_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
