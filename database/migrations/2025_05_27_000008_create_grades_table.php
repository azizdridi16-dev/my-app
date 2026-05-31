<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->foreignId('course_id')->constrained('courses')->onDelete('cascade');
            $table->foreignId('assignment_id')->nullable()->constrained('assignments')->onDelete('set null');
            $table->decimal('score', 5, 2);
            $table->string('grade_letter')->nullable(); // A, B, C, D, F
            $table->string('type')->default('exam'); // assignment, exam, midterm, final, participation
            $table->text('feedback')->nullable();
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->onDelete('set null');
            $table->timestamps();
            
            $table->unique(['student_id', 'course_id', 'assignment_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grades');
    }
};
