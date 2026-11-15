<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

public function up(): void
{
    Schema::create('service_requests', function (Blueprint $table) {
        $table->id('request_id');
        $table->foreignId('resident_id')->nullable()->constrained('users', 'id')->nullOnDelete();
        $table->foreignId('category_id')->constrained('categories', 'category_id')->restrictOnDelete();
        $table->string('reference_number', 30)->unique();
        $table->string('title', 150);
        $table->text('description');
        $table->string('location', 255);
        $table->string('contact_number', 20);
        $table->decimal('latitude', 10, 8)->nullable();
        $table->decimal('longitude', 11, 8)->nullable();
        $table->string('priority', 20)->default('Medium');
        $table->boolean('is_offline_sync')->default(false);
        $table->string('status', 30)->default('Received');
        $table->timestamp('submitted_at')->useCurrent();
        $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
    });
}

public function down(): void
{
    Schema::dropIfExists('service_requests');
}
};