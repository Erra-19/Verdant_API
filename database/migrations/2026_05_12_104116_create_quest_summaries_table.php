<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('quest_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quest_assignment_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('total_steps')->default(0);
            $table->unsignedInteger('total_distance_m')->default(0);
            $table->unsignedInteger('total_duration_s')->default(0);
            $table->unsignedInteger('elevation_gain_m')->default(0);
            $table->unsignedInteger('focus_time_s')->default(0);
            $table->unsignedInteger('xp_earned')->default(0);
            $table->json('stat_gains')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('quest_summaries'); }
};
