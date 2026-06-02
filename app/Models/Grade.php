<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Grade extends Model
{
    use HasFactory;

    protected $fillable = ['student_id', 'course_id', 'assignment_id', 'score', 'grade_letter', 'type', 'feedback', 'teacher_id'];

    protected $casts = [
        'score' => 'float',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    // Mutator: map letter_grade writes to grade_letter column
    public function setLetterGradeAttribute($value): void
    {
        $this->attributes['grade_letter'] = $value;
    }

    // Accessor for compatibility with 'letter_grade' usage
    public function getLetterGradeAttribute(): string
    {
        return $this->grade_letter ?? $this->calculateLetterGrade();
    }

    public function getGradeLetterAttribute(): string
    {
        if ($this->score >= 90) return 'A';
        if ($this->score >= 80) return 'B';
        if ($this->score >= 70) return 'C';
        if ($this->score >= 60) return 'D';
        return 'F';
    }

    private function calculateLetterGrade(): string
    {
        if ($this->score >= 90) return 'A';
        if ($this->score >= 80) return 'B';
        if ($this->score >= 70) return 'C';
        if ($this->score >= 60) return 'D';
        return 'F';
    }

    protected static function booted(): void
    {
        static::saved(function ($grade) {
            if ($grade->student) {
                $grade->student->updateGPA();
            }
        });

        static::deleted(function ($grade) {
            if ($grade->student) {
                $grade->student->updateGPA();
            }
        });
    }
}
