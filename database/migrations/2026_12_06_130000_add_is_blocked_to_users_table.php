<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Добавляет флаг блокировки для существующих установок.
     */
    public function up(): void
    {
        if (Schema::hasColumn('users', 'is_blocked')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_blocked')->default(false)->after('remember_token');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'is_blocked')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_blocked');
        });
    }
};