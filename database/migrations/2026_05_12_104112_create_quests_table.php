<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('quests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('creator_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('quest_categories');
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('rank', ['E','D','C','B','A','S'])->default('D');
            $table->unsignedInteger('base_xp')->default(100);
            $table->enum('type', ['solo','party','public'])->default('solo');
            $table->enum('status', ['draft','active','completed','abandoned'])->default('draft');
            $table->boolean('requires_proof')->default(false);
            $table->timestamp('deadline')->nullable();
            $table->foreignId('party_id')->nullable()->constrained('parties')->nullOnDelete();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->timestamps();
            $table->index(['creator_id','status']);
            $table->index(['type','status']);
        });
    }
    public function down(): void { Schema::dropIfExists('quests'); }
};
