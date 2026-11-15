<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

public function up(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->foreignId('role_id')->nullable()->after('id')->constrained('roles', 'role_id')->cascadeOnUpdate()->restrictOnDelete();
        $table->string('contact_number', 20)->nullable()->after('password');
        $table->string('purok', 50)->nullable()->after('contact_number');
        $table->string('account_status', 20)->default('Active')->after('purok');
    });
}

public function down(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->dropForeign(['role_id']);
        $table->dropColumn(['role_id', 'contact_number', 'purok', 'account_status']);
    });
}

};