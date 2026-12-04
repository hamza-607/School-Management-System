<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    use HasFactory;

    protected $table = "accounts";
    protected $fillable = [
        'code',
        'name',
        'balance',
        'parent_id',
        'is_analytical_account',
        'source',
        'debit_or_credit',
        'type',
        'created_at',
        'updated_at',
    ];

    public function childrens()
    {
        return $this->hasMany(Account::class, 'parent_id');
    }

    public function parent()
    {
        return $this->belongsTo(Account::class, 'parent_id');
    }

    public function analyticalAccounts()
    {
        return $this->hasMany(AnalylicalAccount::class, 'account_code', 'code');
    }

    public function entryRowsFrom()
    {
        return $this->hasMany(EntryRow::class, 'from_code', 'code');
    }

    public function entryRowsTo()
    {
        return $this->hasMany(EntryRow::class, 'to_code', 'code');
    }

    public function boxes()
    {
        return $this->hasMany(Box::class, 'account_code', 'code');
    }

    public function banks()
    {
        return $this->hasMany(Bank::class, 'account_code', 'code');
    }
}
