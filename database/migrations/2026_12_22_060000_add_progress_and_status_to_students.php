<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('academic_status', 20)->default('aktif')->after('approval_status')->index();
            $table->date('lab_start_date')->nullable()->after('academic_status');
            $table->date('target_finish_date')->nullable()->after('lab_start_date');
            $table->json('stage_progress')->nullable()->after('target_finish_date');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['academic_status', 'lab_start_date', 'target_finish_date', 'stage_progress']);
        });
    }
};
