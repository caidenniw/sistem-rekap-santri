<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_classes', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 60)->unique();
            $table->foreignId('officer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['officer_id', 'is_active']);
        });
        Schema::create('teachers', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('code', 32)->nullable()->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('subjects', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::table('students', function (Blueprint $table): void {
            $table->foreignId('class_id')->nullable()->after('name')
                ->constrained('school_classes')->nullOnDelete();
        });
        // weekday: 1 = Senin ... 6 = Sabtu (ISO-8601). Minggu tidak ada jam pelajaran.
        Schema::create('lesson_periods', function (Blueprint $table): void {
            $table->id();
            $table->unsignedTinyInteger('weekday');
            $table->unsignedTinyInteger('period_number');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->timestamps();
            $table->unique(['weekday', 'period_number']);
        });
        Schema::create('class_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->unsignedTinyInteger('period_number');
            $table->foreignId('subject_id')->constrained('subjects');
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->timestamps();
            $table->unique(['class_id', 'weekday', 'period_number'], 'class_schedule_slot_unique');
            $table->index(['weekday', 'period_number']);
        });
        // type: normal | holiday | custom. base_weekday null = jadwal hari itu sendiri,
        // 0 = tanpa jadwal dasar (hanya sesi tambahan), 1-6 = memakai jadwal hari lain.
        Schema::create('academic_calendar_days', function (Blueprint $table): void {
            $table->id();
            $table->date('calendar_date')->unique();
            $table->string('type', 16);
            $table->unsignedTinyInteger('base_weekday')->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamps();
        });
        Schema::create('academic_day_sessions', function (Blueprint $table): void {
            $table->id();
            $table->date('session_date');
            $table->foreignId('class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->unsignedTinyInteger('period_number');
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->string('custom_label', 120)->nullable();
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();
            $table->boolean('is_cancelled')->default(false);
            $table->timestamps();
            $table->unique(['session_date', 'class_id', 'period_number'], 'academic_day_session_unique');
        });
        Schema::create('academic_attendance_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('class_id')->constrained('school_classes');
            $table->date('attendance_date');
            $table->unsignedTinyInteger('period_number');
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->string('subject_name', 120)->nullable();
            $table->string('teacher_name', 120)->nullable();
            $table->string('custom_label', 120)->nullable();
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();
            $table->unsignedInteger('revision')->default(0);
            $table->timestamps();
            $table->unique(['class_id', 'attendance_date', 'period_number'], 'academic_session_slot_unique');
            $table->index(['attendance_date', 'class_id']);
        });
        Schema::create('academic_attendance_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_attendance_session_id')->constrained('academic_attendance_sessions', indexName: 'academic_records_session_fk');
            $table->foreignId('student_id')->constrained('students');
            $table->foreignId('attendance_status_id')->constrained('attendance_statuses');
            $table->foreignId('recorded_by')->constrained('users');
            $table->foreignId('updated_by')->constrained('users');
            $table->timestamps();
            $table->unique(['academic_attendance_session_id', 'student_id'], 'academic_record_student_unique');
            $table->index(['student_id', 'academic_attendance_session_id'], 'academic_record_student_index');
        });
        Schema::create('academic_attendance_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_attendance_record_id')->constrained('academic_attendance_records', indexName: 'academic_changes_record_fk');
            $table->foreignId('from_status_id')->nullable()->constrained('attendance_statuses');
            $table->foreignId('to_status_id')->constrained('attendance_statuses');
            $table->foreignId('changed_by')->constrained('users');
            $table->string('reason', 255)->nullable();
            $table->timestamp('created_at');
        });

        // PBM lama diganti presensi pelajaran berbasis kelas; riwayatnya tetap tersimpan.
        DB::table('activities')->where('group', 'pbm')->update(['is_active' => false]);
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_attendance_changes');
        Schema::dropIfExists('academic_attendance_records');
        Schema::dropIfExists('academic_attendance_sessions');
        Schema::dropIfExists('academic_day_sessions');
        Schema::dropIfExists('academic_calendar_days');
        Schema::dropIfExists('class_schedules');
        Schema::dropIfExists('lesson_periods');
        Schema::table('students', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('class_id');
        });
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('teachers');
        Schema::dropIfExists('school_classes');
    }
};
