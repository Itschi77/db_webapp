<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_invoice_mail_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('invoice_number')->index();
            $table->unsignedBigInteger('order_number')->nullable();
            $table->string('from_address');
            $table->string('from_name')->nullable();
            $table->text('recipient');
            $table->text('intended_recipient')->nullable();
            $table->boolean('external_delivery_enabled')->default(false);
            $table->string('actor')->nullable();
            $table->timestamp('sent_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_invoice_mail_logs');
    }
};
