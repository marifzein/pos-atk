<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JournalEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'journal_id',
        'account_id',
        'debit',
        'credit',
        'memo',
    ];

    protected $casts = [
        'debit'  => 'decimal:2',
        'credit' => 'decimal:2',
    ];

    public function journal()
    {
        return $this->belongsTo(Journal::class, 'journal_id');
    }

    public function account()
    {
        return $this->belongsTo(ChartOfAccount::class, 'account_id');
    }

    // Tambahkan event static boot di JournalEntry
    protected static function booted()
    {
        static::saved(function ($entry) {
            // Cek apakah jurnal header-nya sudah balance saat transaksi selesai
            // Opsional: kirim log warning jika abs(total_debit - total_credit) > 0.01
        });
    }
}