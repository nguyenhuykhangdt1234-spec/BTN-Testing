<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->renameColumn('old_debt', 'credit_balance');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->renameColumn('old_debt', 'credit_balance');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->renameColumn('credit_balance', 'old_debt');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->renameColumn('credit_balance', 'old_debt');
        });
    }
};
