<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bkash_refunds')) {
            return;
        }

        Schema::create('bkash_refunds', function (Blueprint $table) {
            $table->id();

            $table->string('account')->nullable()->index();
            $table->string('refund_trx_id')->nullable()->index();
            $table->string('payment_id')->index();
            $table->string('trx_id')->nullable()->index();
            $table->decimal('amount', 12, 2)->nullable();
            $table->string('currency', 3)->nullable();
            $table->string('transaction_status', 40)->nullable()->index();
            $table->string('sku')->nullable();
            $table->string('reason')->nullable();
            $table->json('raw')->nullable();

            $table->timestamps();

            $table->unique(['payment_id', 'refund_trx_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bkash_refunds');
    }
};
