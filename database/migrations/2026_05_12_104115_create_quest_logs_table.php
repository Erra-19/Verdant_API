<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('quest_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quest_assignment_id')->constrained()->cascadeOnDelete();
            $table->enum('log_type', ['gps_point','step','note','photo','voice','elevation','focus']);
            $table->json('payload');
            $table->timestamp('recorded_at')->useCurrent()->index();
        });
    }
    public function down(): void { Schema::dropIfExists('quest_logs'); }
};
