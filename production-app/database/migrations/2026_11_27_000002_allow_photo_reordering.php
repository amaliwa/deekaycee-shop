<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void { Schema::table('product_images', fn (Blueprint $table) => $table->dropUnique(['product_id', 'position'])); }
    public function down(): void { Schema::table('product_images', fn (Blueprint $table) => $table->unique(['product_id', 'position'])); }
};
