<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bkash_logs')) {
            return;
        }

        Schema::create('bkash_logs', function (Blueprint $table) {
            $table->id();

            $table->string('endpoint')->index();
            $table->string('account', 100)->nullable();
            $table->string('version', 20)->nullable();
            $table->string('correlation_id', 64)->index();
            $table->unsignedInteger('http_status')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->json('request')->nullable();  // secrets redacted
            $table->json('response')->nullable(); // secrets redacted
            $table->string('error', 500)->nullable();
            $table->boolean('failed')->default(false)->index();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bkash_logs');
    }
};
