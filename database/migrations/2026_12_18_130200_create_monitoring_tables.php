<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supervisors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('nidn', 30)->unique();
            $table->string('department', 120)->default('Sistem Informasi');
            $table->string('phone', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('nim', 30)->unique();
            $table->string('prodi', 120)->default('Sistem Informasi');
            $table->unsignedSmallInteger('angkatan')->default(2022);
            $table->string('thesis_title')->nullable();
            $table->string('current_stage', 30)->default('proposal');
            $table->string('approval_status', 20)->default('approved')->index();
            $table->boolean('wifi_active')->default(true);
            $table->unsignedTinyInteger('max_devices')->default(2);
            $table->json('registered_macs')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('student_supervisors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supervisor_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20)->default('pembimbing_1');
            $table->timestamps();
            $table->unique(['student_id', 'supervisor_id']);
        });

        Schema::create('lab_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->default('Aturan Standar Lab Skripsi');
            $table->json('active_days');
            $table->unsignedInteger('min_presence_minutes')->default(360);
            $table->unsignedInteger('min_active_minutes')->default(180);
            $table->unsignedInteger('min_weekly_minutes')->default(1800);
            $table->unsignedInteger('idle_timeout_minutes')->default(60);
            $table->unsignedTinyInteger('max_devices_per_student')->default(2);
            $table->unsignedTinyInteger('absent_alert_days')->default(3);
            $table->boolean('block_distractions')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('name', 150);
            $table->timestamps();
        });

        Schema::create('student_leaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('date')->index();
            $table->string('type', 30)->default('izin');
            $table->text('reason');
            $table->string('attachment_path')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('daily_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('date')->index();
            $table->timestamp('first_login_at')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->unsignedInteger('total_presence_minutes')->default(0);
            $table->unsignedInteger('active_minutes')->default(0);
            $table->unsignedInteger('productive_hits')->default(0);
            $table->unsignedInteger('neutral_hits')->default(0);
            $table->unsignedInteger('distraction_hits')->default(0);
            $table->unsignedTinyInteger('focus_score')->default(100);
            $table->string('status', 25)->default('kurang_jam')->index();
            $table->string('daily_goal')->nullable();
            $table->text('logbook_summary')->nullable();
            $table->string('evidence_path')->nullable();
            $table->string('evidence_link')->nullable();
            $table->timestamp('logbook_submitted_at')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'date']);
        });

        Schema::create('domain_categories', function (Blueprint $table) {
            $table->id();
            $table->string('domain_pattern', 150)->unique();
            $table->string('label', 100);
            $table->string('category', 20)->default('productive')->index();
            $table->boolean('block_during_lab')->default(false);
            $table->timestamps();
        });

        Schema::create('dns_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('date')->index();
            $table->string('framed_ip', 45)->nullable();
            $table->string('domain', 255);
            $table->string('category', 20)->default('neutral')->index();
            $table->unsignedInteger('hit_count')->default(1);
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'date', 'domain']);
        });

        Schema::create('supervisor_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_attendance_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supervisor_id')->constrained()->cascadeOnDelete();
            $table->text('note');
            $table->timestamps();
        });

        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40)->index();
            $table->string('title', 180);
            $table->text('body');
            $table->json('payload')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_notifications');
        Schema::dropIfExists('supervisor_notes');
        Schema::dropIfExists('dns_activity_logs');
        Schema::dropIfExists('domain_categories');
        Schema::dropIfExists('daily_attendances');
        Schema::dropIfExists('student_leaves');
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('lab_rules');
        Schema::dropIfExists('student_supervisors');
        Schema::dropIfExists('students');
        Schema::dropIfExists('supervisors');
    }
};
