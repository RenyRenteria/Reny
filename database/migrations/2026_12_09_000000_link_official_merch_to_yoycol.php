<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('yoycol_products', function (Blueprint $table) {
            $table->string('official_code')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('yoycol_products', function (Blueprint $table) {
            $table->dropUnique(['official_code']);
            $table->dropColumn('official_code');
        });
    }
};
