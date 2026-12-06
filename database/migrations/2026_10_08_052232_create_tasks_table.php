<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Создаёт таблицу тренажёров (задач).
     */
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained();
            $table->string('title', length: 255);
            $table->string('description', length: 255);
            $table->text('content');
            $table->text('reference_code')->nullable();
            $table->string('function_parameters', 255)->default('input');
            $table->text('sample_input')->nullable();
            $table->text('answer');
            $table->enum('status', ['CREATED', 'APPROVED', 'REJECTED', 'ARCHIVED'])->default('CREATED');
            $table->text('automated_test_code')->nullable();
            $table->enum('test_generation_status', ['none', 'pending', 'succeeded', 'failed'])->default('none');
            $table->text('test_generation_error')->nullable();
            $table->timestamp('tests_generated_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Удаляет таблицу тренажёров.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};