<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

public function up(): void
{
    Schema::create('status_history', function (Blueprint $table) {
        $table->id('history_id');
        $table->foreignId('request_id')->constrained('service_requests', 'request_id')->cascadeOnDelete();
        $table->foreignId('updated_by')->constrained('users', 'id')->restrictOnDelete();
        $table->string('previous_status', 30);
        $table->string('new_status', 30);
        $table->text('remarks')->nullable();
        $table->timestamp('changed_at')->useCurrent();
    });
}

public function down(): void
{
    Schema::dropIfExists('status_history');
}
};