<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paypal_refund_reviews', function (Blueprint $table) {
            $table->id();
            $table->string('provider_capture_id', 127);
            $table->string('provider_refund_id', 127);
            $table->bigInteger('amount_cents');
            $table->string('currency', 3);
            $table->timestamp('refunded_at');
            $table->timestamp('assigned_at')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['provider_capture_id', 'provider_refund_id'], 'paypal_review_capture_refund');
            $table->index(['assigned_at', 'refunded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paypal_refund_reviews');
    }
};
