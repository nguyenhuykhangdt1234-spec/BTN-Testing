<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificate_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_code', 40)->unique();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('certificate_type', 30);
            $table->string('purpose', 30);
            $table->text('other_purpose')->nullable();
            $table->unsignedTinyInteger('quantity');
            $table->string('contact_email', 254);
            $table->string('delivery_method', 20);
            $table->string('status', 20)->default('pending');
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['student_id', 'certificate_type', 'status'], 'cert_student_type_status_idx');
            $table->index(['student_id', 'created_at', 'id'], 'cert_student_history_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_requests');
    }
};
