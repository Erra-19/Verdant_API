<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('name');
            $table->string('username', 30)->unique()->after('id');
            $table->string('avatar_url')->nullable()->after('email_verified_at');
            $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete()->after('avatar_url');
            $table->unsignedInteger('level')->default(1)->after('class_id');
            $table->unsignedBigInteger('xp_total')->default(0)->after('level');
            $table->unsignedBigInteger('xp_current')->default(0)->after('xp_total');
            $table->unsignedBigInteger('gold')->default(0)->after('xp_current');
            $table->unsignedInteger('streak_current')->default(0)->after('gold');
            $table->unsignedInteger('streak_best')->default(0)->after('streak_current');
            $table->date('last_active_date')->nullable()->after('streak_best');
            $table->enum('profile_visibility', ['private', 'public'])->default('private')->after('last_active_date');
            $table->boolean('store_gps_server')->default(false)->after('profile_visibility');
        });
    }
    public function down(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['class_id']);
            $table->dropColumn(['username','avatar_url','class_id','level','xp_total','xp_current','gold','streak_current','streak_best','last_active_date','profile_visibility','store_gps_server']);
            $table->string('name')->after('id');
        });
    }
};
