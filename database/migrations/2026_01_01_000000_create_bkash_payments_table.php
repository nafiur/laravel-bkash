<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bkash_payments')) {
            return;
        }

        Schema::create('bkash_payments', function (Blueprint $table) {
            $table->id();

            $table->string('account')->nullable()->index();
            $table->string('payment_id')->unique();
            $table->string('trx_id')->nullable()->index();
            $table->string('agreement_id')->nullable()->index();
            $table->decimal('amount', 12, 2)->nullable();
            $table->string('currency', 3)->nullable();
            $table->string('intent', 20)->nullable();
            $table->string('merchant_invoice_number')->nullable();
            $table->string('transaction_status', 40)->nullable()->index();
            $table->string('payer_account', 20)->nullable();
            $table->string('payer_reference', 255)->nullable();
            $table->json('raw')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bkash_payments');
    }
};
