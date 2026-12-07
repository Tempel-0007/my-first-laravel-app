<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('employee_number', 20)->unique();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->unique();
            $table->string('phone', 30)->nullable();
            $table->string('gender', 20)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->text('address')->nullable();
            $table->string('profile_photo')->nullable();
            $table->string('job_title');
            $table->date('joining_date');
            $table->string('employment_status', 20)->default('active')->index();
            $table->string('emergency_contact')->nullable();
            $table->timestamps();

            $table->index(['department_id', 'employment_status']);
            $table->index('last_name');
            $table->index('joining_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
