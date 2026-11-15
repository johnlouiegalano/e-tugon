<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

public function up(): void
{
    Schema::create('assignments', function (Blueprint $table) {
        $table->id('assignment_id');
        $table->foreignId('request_id')->constrained('service_requests', 'request_id')->cascadeOnDelete();
        $table->foreignId('assigned_to')->constrained('users', 'id')->restrictOnDelete();
        $table->foreignId('assigned_by')->constrained('users', 'id')->restrictOnDelete();
        $table->text('instructions')->nullable();
        $table->timestamp('assigned_at')->useCurrent();
        $table->string('assignment_status', 30)->default('Assigned');
    });
}

public function down(): void
{
    Schema::dropIfExists('assignments');
}
};