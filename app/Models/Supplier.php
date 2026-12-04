<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;

    protected $table = 'suppliers';

    protected $fillable = [
        'name',
        'e_name',
        'phone',
        'address',
        'notes',
        'created_at',
        'updated_at',
    ];

    public function analyticalAccount()
    {
        return $this->morphOne(AnalylicalAccount::class, 'owner');
    }
}
