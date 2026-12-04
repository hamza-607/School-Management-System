<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EntryRow extends Model
{
    use HasFactory;

    
    protected $table = "entry_rows";

    protected $fillable = [
        'entry_id',

        'from_code',
        'to_code',
        
        'from_analytical_account_id',
        'to_analytical_account_id',

        'amount',
        'description',
        'created_at',
        'updated_at',
    ];

    public function entrie()
    {
        return $this->belongsTo(Entry::class);
    }

    public function fromMainAccount()
    {
        return $this->belongsTo(Account::class, 'from_code', 'code');
    }

    public function toMainAccount()
    {
        return $this->belongsTo(Account::class, 'to_code', 'code');
    }

    public function fromAnalyticalAccount()
    {
        return $this->belongsTo(AnalylicalAccount::class, 'from_analytical_account_id', 'id');
    }

    public function toAnalyticalAccount()
    {
        return $this->belongsTo(AnalylicalAccount::class, 'to_analytical_account_id', 'id');
    }
}
