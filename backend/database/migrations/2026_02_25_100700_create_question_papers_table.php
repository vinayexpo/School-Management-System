<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_papers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('exam_id')->nullable();
            $table->foreign('exam_id')->references('id')->on('exams')->onDelete('set null');
            $table->uuid('created_by')->nullable();
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->timestamps();
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('question_paper_id');
            $table->foreign('question_paper_id')->references('id')->on('question_papers')->onDelete('cascade');
            $table->text('text');
            $table->json('options')->nullable();
            $table->string('correct_answer')->nullable();
            $table->decimal('marks', 5, 2)->default(1);
            $table->timestamps();
        });

        Schema::create('student_exam_answers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('student_id');
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->uuid('question_id');
            $table->foreign('question_id')->references('id')->on('questions')->onDelete('cascade');
            $table->text('answer')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->timestamps();
        });

        Schema::create('student_exam_results', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('student_id');
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->uuid('weekly_exam_id');
            $table->foreign('weekly_exam_id')->references('id')->on('weekly_exams')->onDelete('cascade');
            $table->decimal('total_marks', 5, 2)->nullable();
            $table->decimal('percentage', 5, 2)->nullable();
            $table->string('grade')->nullable();
            $table->unique(['student_id', 'weekly_exam_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_exam_results');
        Schema::dropIfExists('student_exam_answers');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('question_papers');
    }
};
