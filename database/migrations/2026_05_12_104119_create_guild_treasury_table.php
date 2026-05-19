<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('guild_treasury', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quest_assignment_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('xp_amount');
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }
    public function down(): void { Schema::dropIfExists('guild_treasury'); }
};
