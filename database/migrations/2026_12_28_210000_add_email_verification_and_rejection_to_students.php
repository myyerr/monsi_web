<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->text('pending_wifi_secret')->nullable()->after('wifi_active');
            $table->string('verification_code_hash')->nullable()->after('pending_wifi_secret');
            $table->timestamp('verification_expires_at')->nullable()->after('verification_code_hash');
            $table->unsignedTinyInteger('verification_attempts')->default(0)->after('verification_expires_at');
            $table->text('rejection_reason')->nullable()->after('verification_attempts');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'pending_wifi_secret',
                'verification_code_hash',
                'verification_expires_at',
                'verification_attempts',
                'rejection_reason',
            ]);
        });
    }
};
