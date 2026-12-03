<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bkash_agreements')) {
            return;
        }

        Schema::create('bkash_agreements', function (Blueprint $table) {
            $table->id();

            $table->string('account')->nullable()->index();
            $table->string('agreement_id')->unique();
            $table->string('payment_id')->nullable()->index();
            $table->string('agreement_status', 40)->nullable()->index();
            $table->string('payer_account', 20)->nullable();
            $table->string('payer_reference', 255)->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->json('raw')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bkash_agreements');
    }
};
