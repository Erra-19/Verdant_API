<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('quest_proofs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quest_assignment_id')->constrained()->cascadeOnDelete();
            $table->enum('proof_type', ['photo','text','stats']);
            $table->string('file_url')->nullable();
            $table->text('text_content')->nullable();
            $table->json('stats_snapshot')->nullable();
            $table->timestamp('visible_to_poster_until')->nullable();
            $table->timestamp('deleted_at')->nullable()->index();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('quest_proofs'); }
};
