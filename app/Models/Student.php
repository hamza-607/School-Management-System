<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'e_name',
        'picture',
        'phoneNumber',
        'date_of_birth',
        'gender',
        'address',
        'is_active',
        'created_at',
        'updated_at'
    ];

    public function student_parents()
    {
        return $this->hasMany(Student_parent::class, 'student_id', 'id');
    }

    public function files()
    {
        return $this->morphMany(File::class, 'owner')->latest();
    }

    public function penalties()
    {
        return $this->hasMany(Student_penalties::class);
    }

    public function student_enrollments()
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    public function student_scores()
    {
        return $this->hasMany(StudentScore::class);
    }

    public function student_attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function analyticalAccounts()
    {
        return $this->morphMany(AnalylicalAccount::class, 'owner');
    }
}