<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'enrollment_number', 'enrollment_year', 'section', 'gpa'];

    protected $casts = [
        'gpa' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function courses()
    {
        return $this->hasManyThrough(Course::class, Enrollment::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function assignments()
    {
        return $this->hasManyThrough(Assignment::class, Enrollment::class, 'student_id', 'course_id', 'id', 'course_id');
    }

    public function calculateGPA(): float
    {
        $grades = $this->grades()->get();
        if ($grades->isEmpty()) {
            return 0;
        }

        $totalGrade = 0;
        $count = 0;
        
        foreach ($grades as $grade) {
            $totalGrade += $grade->score;
            $count++;
        }

        return $count > 0 ? round($totalGrade / $count, 2) : 0;
    }

    public function updateGPA(): void
    {
        $this->gpa = $this->calculateGPA();
        $this->save();
    }

    public function getEnrolledCourses()
    {
        return $this->enrollments()
            ->where('status', 'active')
            ->with('course')
            ->get();
    }
}

