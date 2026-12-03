<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('bio')->nullable();
            $table->string('avatar_path')->nullable();
            $table->string('locale', 5)->default('lv');
            $table->boolean('notifications_enabled')->default(true);
            $table->time('work_day_start')->default('09:00:00');
            $table->time('work_day_end')->default('17:00:00');
            $table->unsignedSmallInteger('daily_work_limit_minutes')->default(480);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'bio',
                'avatar_path',
                'locale',
                'notifications_enabled',
                'work_day_start',
                'work_day_end',
                'daily_work_limit_minutes',
            ]);
        });
    }
};
