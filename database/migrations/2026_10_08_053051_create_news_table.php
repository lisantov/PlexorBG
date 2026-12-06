<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Создаёт таблицу новостей.
     */
    public function up(): void
    {
        Schema::create('news', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('author_id')->constrained('users');
            $table->string('title', length: 255);
            $table->text('content');
            $table->string('image_path')->nullable();
            $table->enum('status', ['PUBLISHED', 'DRAFT', 'HIDDEN', 'ARCHIVED'])->default('PUBLISHED');
            $table->timestamps();
        });
    }

    /**
     * Удаляет таблицу новостей.
     */
    public function down(): void
    {
        Schema::dropIfExists('news');
    }
};