<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bank extends Model
{
    use HasFactory;

    protected $table = 'banks';

    protected $fillable = [
        'name',
        'iban',
        'swift',
        'notes',
        'created_at',
        'updated_at'
    ];
    
    public function analyticalAccount()
    {
        return $this->morphOne(AnalylicalAccount::class, 'owner');
    }
}
