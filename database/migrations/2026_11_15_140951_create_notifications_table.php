<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

public function up(): void
{
    Schema::create('notifications', function (Blueprint $table) {
        $table->id('notification_id');
        $table->foreignId('user_id')->nullable()->constrained('users', 'id')->nullOnDelete();
        $table->foreignId('request_id')->nullable()->constrained('service_requests', 'request_id')->cascadeOnDelete();
        $table->string('recipient_contact', 100)->nullable();
        $table->string('message', 255);
        $table->string('notification_type', 50);
        $table->boolean('is_read')->default(false);
        $table->timestamp('created_at')->useCurrent();
    });
}

public function down(): void
{
    Schema::dropIfExists('notifications');
}
};