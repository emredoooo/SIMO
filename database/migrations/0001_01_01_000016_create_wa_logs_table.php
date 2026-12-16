<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wa_logs', function (Blueprint $table) {
            $table->id();
            $table->enum('recipient_type', ['customer', 'freelance_sales', 'owner']);
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->string('phone', 30);
            $table->enum('message_type', ['invoice', 'ready', 'sales_commission', 'reminder_6m']);
            $table->text('message');
            $table->enum('status', ['queued', 'sent', 'failed', 'manual_fallback'])->default('queued');
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wa_logs');
    }
};
