<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('parties', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('leader_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('max_members')->default(5);
            $table->enum('status', ['forming', 'active', 'disbanded'])->default('forming');
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('parties'); }
};
