<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Journal extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'voucher_no',
        'transaction_date',
        'source_type',
        'reference_no',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'transaction_date' => 'date',
    ];

    public function entries()
    {
        return $this->hasMany(JournalEntry::class, 'journal_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Helper untuk hitung total debit & kredit
    public function getTotalDebitAttribute()
    {
        return $this->entries->sum('debit');
    }

    public function getTotalCreditAttribute()
    {
        return $this->entries->sum('credit');
    }

    public function isBalanced(): bool
    {
        return abs($this->total_debit - $this->total_credit) < 0.01;
    }
}