<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AnalylicalAccount extends Model
{
    use HasFactory;

    protected $table = "analytical_accounts";

    protected $fillable = [
        'balance',
        'owner_id',
        'account_code',
        'owner_type',
        'created_at',
        'updated_at',
    ];

    public function mainAccount()
    {
        return $this->belongsTo(Account::class, 'account_code', 'code');
    }

    public function owner()
    {
        return $this->morphTo();
    }

    public function entryRowsFrom()
    {
        return $this->hasMany(EntryRow::class, 'from_analytical_account_id', 'id');
    }

    public function entryRowsTo()
    {
        return $this->hasMany(EntryRow::class, 'to_analytical_account_id', 'id');
    }
}
