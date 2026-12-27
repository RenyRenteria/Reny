<?php

use App\Services\Commerce\MerchCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merch_products', function (Blueprint $table) {
            $table->string('code', 40)->primary();
            $table->string('base', 40);
        });
        Schema::create('merch_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('previous_id')->nullable();
            $table->foreignId('restored_from')->nullable();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('payload');
            $table->boolean('published');
            $table->timestamp('created_at');
        });
        Schema::create('merch_collections', function (Blueprint $table) {
            $table->string('slug')->primary();
            $table->foreignId('head_id')->constrained('merch_revisions');
            $table->foreignId('published_id')->constrained('merch_revisions');
        });

        MerchCatalog::import();
    }

    public function down(): void
    {
        Schema::dropIfExists('merch_collections');
        Schema::dropIfExists('merch_revisions');
        Schema::dropIfExists('merch_products');
    }
};
