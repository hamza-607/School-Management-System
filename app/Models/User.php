<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function staff()
    {
        return $this->hasOne(Staff::class);
    }

    public function spatieModelHasRole()
    {
        return $this->morphOne(SpatieModelHasRole::class, 'model');
    }

    public function up_files()
    {
        return $this->morphMany(File::class, 'owner');
    }

    public function student_penalties()
    {
        return $this->hasMany(Student_penalties::class, 'user_id');
    }

    public function student_enrollments_decided_by()
    {
        return $this->hasMany(StudentEnrollment::class, 'decided_by');
    }

    public function student_enrollments_updated_by()
    {
        return $this->hasMany(StudentEnrollment::class, 'updated_by');
    }

    public function entries()
    {
        return $this->hasMany(Entry::class);
    }
}
