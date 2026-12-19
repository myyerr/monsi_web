<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('badges', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 120);
            $table->string('description', 255);
            $table->string('category', 30)->default('milestone')->index();
            $table->string('tier', 20)->default('teal');
            $table->unsignedInteger('points')->default(10);
            $table->timestamps();
        });

        Schema::create('student_badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('badge_id')->constrained()->cascadeOnDelete();
            $table->timestamp('awarded_at')->useCurrent();
            $table->timestamps();
            $table->unique(['student_id', 'badge_id']);
        });

        Schema::create('lab_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('badge_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30)->index();
            $table->string('title', 180);
            $table->text('message');
            $table->unsignedInteger('cheers_count')->default(0);
            $table->timestamps();
        });

        Schema::create('milestone_cheers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_milestone_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['lab_milestone_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('milestone_cheers');
        Schema::dropIfExists('lab_milestones');
        Schema::dropIfExists('student_badges');
        Schema::dropIfExists('badges');
    }
};
