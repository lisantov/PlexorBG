<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Добавляет поля автотестов к существующим таблицам tasks.
     */
    public function up(): void
    {
        if (! Schema::hasTable('tasks')) {
            return;
        }

        Schema::table('tasks', function (Blueprint $table) {
            if (! Schema::hasColumn('tasks', 'automated_test_code')) {
                $table->text('automated_test_code')->nullable()->after('status');
            }
            if (! Schema::hasColumn('tasks', 'test_generation_status')) {
                $table->enum('test_generation_status', ['none', 'pending', 'succeeded', 'failed'])
                    ->default('none')
                    ->after('automated_test_code');
            }
            if (! Schema::hasColumn('tasks', 'test_generation_error')) {
                $table->text('test_generation_error')->nullable()->after('test_generation_status');
            }
            if (! Schema::hasColumn('tasks', 'tests_generated_at')) {
                $table->timestamp('tests_generated_at')->nullable()->after('test_generation_error');
            }
        });
    }

    /**
     * Удаляет поля автотестов.
     */
    public function down(): void
    {
        if (! Schema::hasTable('tasks')) {
            return;
        }

        Schema::table('tasks', function (Blueprint $table) {
            $columns = [
                'tests_generated_at',
                'test_generation_error',
                'test_generation_status',
                'automated_test_code',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('tasks', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};