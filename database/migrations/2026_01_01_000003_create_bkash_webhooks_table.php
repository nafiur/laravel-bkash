<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bkash_webhooks')) {
            return;
        }

        Schema::create('bkash_webhooks', function (Blueprint $table) {
            $table->id();

            $table->string('message_id', 128)->unique();
            $table->string('type', 40)->nullable()->index();
            $table->string('topic_arn')->nullable();
            $table->string('payment_id')->nullable()->index();
            $table->string('trx_id')->nullable()->index();
            $table->string('transaction_status', 40)->nullable()->index();
            $table->json('message')->nullable();
            $table->json('envelope')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bkash_webhooks');
    }
};
