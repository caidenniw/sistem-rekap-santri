<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('activity_id')->constrained();
            $table->date('attendance_date');
            $table->unsignedInteger('revision')->default(0);
            $table->timestamps();
            $table->unique(['activity_id', 'attendance_date']);
            $table->index(['attendance_date', 'activity_id']);
        });
        Schema::create('attendance_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('attendance_session_id')->constrained();
            $table->foreignId('student_id')->constrained();
            $table->foreignId('attendance_status_id')->constrained();
            $table->foreignId('recorded_by')->constrained('users');
            $table->foreignId('updated_by')->constrained('users');
            $table->timestamps();
            $table->unique(['attendance_session_id', 'student_id'], 'attendance_session_student_unique');
            $table->index(['student_id', 'attendance_session_id'], 'attendance_student_session_index');
        });
        Schema::create('attendance_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('attendance_record_id')->constrained();
            $table->foreignId('from_status_id')->nullable()->constrained('attendance_statuses');
            $table->foreignId('to_status_id')->constrained('attendance_statuses');
            $table->foreignId('changed_by')->constrained('users');
            $table->string('reason', 255)->nullable();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_changes');
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('attendance_sessions');
    }
};
