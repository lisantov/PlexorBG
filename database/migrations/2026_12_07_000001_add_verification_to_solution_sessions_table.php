<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solution_sessions', function (Blueprint $table) {
            $table->enum('verification_status', [
                'none',
                'pending',
                'running',
                'passed',
                'failed',
                'error',
            ])->default('none')->after('payload');
            $table->json('verification_report')->nullable()->after('verification_status');
            $table->timestamp('verification_checked_at')->nullable()->after('verification_report');
        });
    }

    public function down(): void
    {
        Schema::table('solution_sessions', function (Blueprint $table) {
            $table->dropColumn([
                'verification_status',
                'verification_report',
                'verification_checked_at',
            ]);
        });
    }
};