<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Box extends Model
{
    use HasFactory;

    protected $table = 'boxes';

    protected $fillable = [
        'name',
        'notes',
        'created_at',
        'updated_at'
    ];

     public function analyticalAccount()
    {
        return $this->morphOne(AnalylicalAccount::class, 'owner');
    }
}
