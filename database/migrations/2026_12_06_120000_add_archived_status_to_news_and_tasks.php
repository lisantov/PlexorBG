<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Добавляет статус ARCHIVED в существующие установки MySQL.
     */
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        DB::statement(
            "ALTER TABLE news MODIFY status ENUM('PUBLISHED', 'DRAFT', 'HIDDEN', 'ARCHIVED') NOT NULL DEFAULT 'PUBLISHED'"
        );

        DB::statement(
            "ALTER TABLE tasks MODIFY status ENUM('CREATED', 'APPROVED', 'REJECTED', 'ARCHIVED') NOT NULL DEFAULT 'CREATED'"
        );
    }

    /**
     * Откат без удаления уже архивированных записей.
     */
    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        DB::statement(
            "ALTER TABLE news MODIFY status ENUM('PUBLISHED', 'DRAFT', 'HIDDEN') NOT NULL DEFAULT 'PUBLISHED'"
        );

        DB::statement(
            "ALTER TABLE tasks MODIFY status ENUM('CREATED', 'APPROVED', 'REJECTED') NOT NULL DEFAULT 'CREATED'"
        );
    }
};