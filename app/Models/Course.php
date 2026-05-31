<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'description', 'credits', 'semester', 'teacher_id', 'max_students'];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function students()
    {
        return $this->hasManyThrough(Student::class, Enrollment::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    // Accessors for compatibility
    public function getCourseCodeAttribute(): string
    {
        return $this->code;
    }

    public function getTitleAttribute(): string
    {
        return $this->name;
    }

    public function getAverageGrade(): float
    {
        $grades = $this->grades()->get();
        if ($grades->isEmpty()) {
            return 0;
        }
        return round($grades->avg('score'), 2);
    }

    public function getEnrolledStudentsCount(): int
    {
        return $this->enrollments()->where('status', 'active')->count();
    }
}
