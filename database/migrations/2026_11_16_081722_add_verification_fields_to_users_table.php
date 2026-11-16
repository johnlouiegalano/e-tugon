<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name', 80)->nullable()->after('name');
            $table->string('middle_name', 50)->nullable()->after('first_name');
            $table->string('last_name', 80)->nullable()->after('middle_name');
            $table->string('purok_clearance_path', 255)->nullable()->after('purok');
            $table->string('otp_code', 6)->nullable()->after('purok_clearance_path');
            $table->timestamp('otp_expires_at')->nullable()->after('otp_code');
            $table->timestamp('privacy_accepted_at')->nullable()->after('otp_expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'first_name',
                'middle_name',
                'last_name',
                'purok_clearance_path',
                'otp_code',
                'otp_expires_at',
                'privacy_accepted_at',
            ]);
        });
    }
};
