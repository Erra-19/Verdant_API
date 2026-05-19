<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('user_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('STR')->default(0);
            $table->unsignedInteger('INT')->default(0);
            $table->unsignedInteger('DEX')->default(0);
            $table->unsignedInteger('WIS')->default(0);
            $table->unsignedInteger('CHA')->default(0);
            $table->unsignedInteger('VIT')->default(0);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('user_stats'); }
};
