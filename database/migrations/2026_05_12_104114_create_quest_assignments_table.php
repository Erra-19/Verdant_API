<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('quest_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quest_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('role', ['creator','taker','party_member'])->default('creator');
            $table->enum('status', ['active','submitted','approved','rejected','abandoned'])->default('active');
            $table->string('board_alias')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedInteger('xp_awarded')->default(0);
            $table->timestamps();
            $table->index(['quest_id','status']);
            $table->index(['user_id','status']);
        });
    }
    public function down(): void { Schema::dropIfExists('quest_assignments'); }
};
