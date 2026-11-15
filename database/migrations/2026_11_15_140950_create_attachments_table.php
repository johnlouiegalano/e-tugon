<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

public function up(): void
{
    Schema::create('attachments', function (Blueprint $table) {
        $table->id('attachment_id');
        $table->foreignId('request_id')->constrained('service_requests', 'request_id')->cascadeOnDelete();
        $table->string('attachment_type', 20)->default('Before');
        $table->string('file_name', 255);
        $table->string('file_path', 255);
        $table->timestamp('uploaded_at')->useCurrent();
    });
}

public function down(): void
{
    Schema::dropIfExists('attachments');
}
};