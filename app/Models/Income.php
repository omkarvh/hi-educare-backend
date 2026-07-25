<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;
use Carbon\Carbon;

class Income extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'school_id', 'income_head_id', 'name', 'invoice_number', 
        'date', 'amount', 'attachment', 'description', 'school_bank_account_id',
        'journal_entry_id',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function incomeHead()
    {
        return $this->belongsTo(IncomeHead::class);
    }

    public function schoolBankAccount()
    {
        return $this->belongsTo(SchoolBankAccount::class);
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class);
    }
}