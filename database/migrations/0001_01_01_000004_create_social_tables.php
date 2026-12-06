<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Комментарии и лайки (полиморфные связи).
     */
    public function up(): void
    {
        Schema::create('commentaries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('commentable_type');
            $table->uuid('commentable_id');
            $table->foreignUuid('user_id')->constrained();
            $table->foreignUuid('parent_id')->nullable()->constrained('commentaries')->cascadeOnDelete();
            $table->text('content');
            $table->timestamps();

            $table->index(['commentable_type', 'commentable_id']);
        });

        Schema::create('likes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->uuidMorphs('likeable');
            $table->timestamps();

            $table->unique(['user_id', 'likeable_type', 'likeable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('likes');
        Schema::dropIfExists('commentaries');
    }
};