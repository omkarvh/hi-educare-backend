<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable;

class FeeChallan extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'student_id',
        'challan_number',
        'challan_type',
        'status',
        'total_amount',
        'paid_amount',
        'payment_mode',
        'payment_date',
        'transaction_id',
        'school_bank_account_id',
        'fee_deposit_id',
        'due_date',
        'notes',
        'created_by',
        'paid_by',
    ];

    protected $casts = [
        'due_date' => 'date',
        'payment_date' => 'date',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
    ];

    // --- Relationships ---

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(FeeChallanItem::class);
    }

    public function schoolBankAccount(): BelongsTo
    {
        return $this->belongsTo(SchoolBankAccount::class);
    }

    public function feeDeposit(): BelongsTo
    {
        return $this->belongsTo(FeeDeposit::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    // --- Helpers ---

    /**
     * Check if the challan's due date has passed.
     */
    public function isOverdue(): bool
    {
        return $this->status === 'pending' && $this->due_date->isPast();
    }

    /**
     * Get human-readable status with styling context.
     *
     * @return array{label: string, class: string}
     */
    public function getStatusBadge(): array
    {
        return match ($this->status) {
            'pending' => ['label' => $this->isOverdue() ? 'Overdue' : 'Awaiting Payment', 'class' => $this->isOverdue() ? 'danger' : 'warning'],
            'paid' => ['label' => 'Paid', 'class' => 'success'],
            'cancelled' => ['label' => 'Cancelled', 'class' => 'secondary'],
            'expired' => ['label' => 'Expired', 'class' => 'dark'],
            default => ['label' => ucfirst($this->status), 'class' => 'info'],
        };
    }
}
