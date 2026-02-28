<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('syllabus', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('class_id')->nullable();
            $table->foreign('class_id')->references('id')->on('classes')->onDelete('cascade');
            $table->uuid('subject_id')->nullable();
            $table->foreign('subject_id')->references('id')->on('subjects')->onDelete('set null');
            $table->string('chapter_name');
            $table->json('topics')->nullable();
            $table->integer('order')->default(0);
            $table->timestamps();
        });

        Schema::create('syllabus_schedule', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('syllabus_id');
            $table->foreign('syllabus_id')->references('id')->on('syllabus')->onDelete('cascade');
            $table->date('planned_date')->nullable();
            $table->date('completed_date')->nullable();
            $table->enum('status', ['pending', 'in_progress', 'completed'])->default('pending');
            $table->timestamps();
        });

        Schema::create('weekly_exams', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('exam_title');
            $table->uuid('class_id')->nullable();
            $table->foreign('class_id')->references('id')->on('classes')->onDelete('set null');
            $table->uuid('subject_id')->nullable();
            $table->foreign('subject_id')->references('id')->on('subjects')->onDelete('set null');
            $table->date('exam_date')->nullable();
            $table->time('exam_time')->nullable();
            $table->integer('total_marks')->default(100);
            $table->string('syllabus_type')->nullable();
            $table->string('exam_type_label')->nullable();
            $table->timestamps();
        });

        Schema::create('weekly_exam_syllabus', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('weekly_exam_id');
            $table->foreign('weekly_exam_id')->references('id')->on('weekly_exams')->onDelete('cascade');
            $table->uuid('syllabus_id');
            $table->foreign('syllabus_id')->references('id')->on('syllabus')->onDelete('cascade');
            $table->unique(['weekly_exam_id', 'syllabus_id']);
        });

        Schema::create('teacher_syllabus_map', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('teacher_id');
            $table->foreign('teacher_id')->references('id')->on('teachers')->onDelete('cascade');
            $table->uuid('syllabus_id');
            $table->foreign('syllabus_id')->references('id')->on('syllabus')->onDelete('cascade');
            $table->enum('status', ['pending', 'in_progress', 'completed'])->default('pending');
            $table->unique(['teacher_id', 'syllabus_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_syllabus_map');
        Schema::dropIfExists('weekly_exam_syllabus');
        Schema::dropIfExists('weekly_exams');
        Schema::dropIfExists('syllabus_schedule');
        Schema::dropIfExists('syllabus');
    }
};
