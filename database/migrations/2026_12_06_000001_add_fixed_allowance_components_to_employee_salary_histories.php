<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('employee_salary_histories', function (Blueprint $table) {
            $table->json('fixed_allowance_components')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('employee_salary_histories', function (Blueprint $table) {
            $table->dropColumn('fixed_allowance_components');
        });
    }
};
