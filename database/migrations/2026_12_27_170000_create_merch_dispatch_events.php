<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merch_dispatch_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('stage', 24);
            $table->unsignedInteger('shipping_cents')->nullable();
            $table->text('reference')->nullable();
            $table->timestamp('created_at');
            $table->unique(['order_id', 'stage']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merch_dispatch_events');
    }
};
