<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('preferred_contact_method', 10)->default('email');
            $table->string('emergency_contact_name', 100)->nullable();
            $table->string('emergency_contact_phone', 10)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'preferred_contact_method',
                'emergency_contact_name',
                'emergency_contact_phone',
            ]);
        });
    }
};
