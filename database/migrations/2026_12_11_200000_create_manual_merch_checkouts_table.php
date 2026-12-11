<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manual_merch_checkouts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('order_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('product_code', 80);
            $table->string('session_hash', 64);
            $table->unsignedInteger('amount_cents');
            $table->text('snapshot');
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manual_merch_checkouts');
    }
};
