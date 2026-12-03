<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->string('background', 32)->default('forest');
            $table->timestamps();
        });

        Schema::create('board_columns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_id')->constrained()->cascadeOnDelete();
            $table->string('key', 32);
            $table->string('name', 80);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['board_id', 'key']);
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('board_id')->nullable()->after('user_id')->constrained('boards')->nullOnDelete();
            $table->string('board_column', 32)->default('todo')->after('status');
            $table->unsignedInteger('board_position')->default(0)->after('board_column');
            $table->index(['board_id', 'board_column', 'board_position']);
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropForeign(['board_id']);
            $table->dropIndex(['board_id', 'board_column', 'board_position']);
            $table->dropColumn(['board_id', 'board_column', 'board_position']);
        });
        Schema::dropIfExists('board_columns');
        Schema::dropIfExists('boards');
    }
};
