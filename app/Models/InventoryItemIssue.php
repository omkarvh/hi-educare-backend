<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryItemIssue extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'school_id',
        'inventory_item_id',
        'issued_to_type',
        'issued_to_id',
        'issued_by',
        'quantity',
        'issue_date',
        'return_date',
        'status',
        'remarks',
    ];

    protected $casts = [
        'issue_date'  => 'date',
        'return_date' => 'date',
    ];

    /** Map of the supported issuee types to their model classes. */
    public const ISSUEE_MODELS = [
        'staff'      => Staff::class,
        'student'    => Student::class,
        'department' => Department::class,
    ];

    protected $appends = ['issued_to_name'];

    /**
     * Get the item that was issued.
     */
    public function item()
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    /**
     * The user who recorded the issuance.
     */
    public function issuedBy()
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /**
     * Resolve the recipient model (staff / student / department).
     */
    public function issuee(): ?Model
    {
        $class = self::ISSUEE_MODELS[$this->issued_to_type] ?? null;
        if (!$class || !$this->issued_to_id) {
            return null;
        }

        return $class::find($this->issued_to_id);
    }

    /**
     * Human-readable recipient name for tables and logs.
     */
    public function getIssuedToNameAttribute(): string
    {
        $issuee = $this->issuee();

        if (!$issuee) {
            return 'Deleted ' . ucfirst($this->issued_to_type ?? 'recipient');
        }

        return match ($this->issued_to_type) {
            'staff'      => $issuee->user?->name ?? 'Staff #' . $issuee->id,
            'student'    => $issuee->full_name . ($issuee->admission_no ? ' (' . $issuee->admission_no . ')' : ''),
            'department' => $issuee->name,
            default      => (string) $this->issued_to_id,
        };
    }
}
