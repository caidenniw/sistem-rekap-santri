<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table): void {
            $table->id();
            $table->string('student_number', 32)->unique();
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('activities', function (Blueprint $table): void {
            $table->id();
            $table->string('category', 16);
            $table->string('group', 16);
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->unique(['category', 'name']);
            $table->timestamps();
        });
        Schema::create('attendance_statuses', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 24)->unique();
            $table->string('label', 60);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_statuses');
        Schema::dropIfExists('activities');
        Schema::dropIfExists('students');
    }
};
