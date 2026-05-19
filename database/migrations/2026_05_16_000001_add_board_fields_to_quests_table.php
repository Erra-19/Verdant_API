<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('quests', function (Blueprint $table) {
            $table->enum('board_type', ['quest', 'news'])->default('quest')->after('type');
            $table->timestamp('pinned_until')->nullable()->after('board_type');
        });
    }

    public function down(): void
    {
        Schema::table('quests', function (Blueprint $table) {
            $table->dropColumn(['board_type', 'pinned_until']);
        });
    }
};
