<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One audited manual change made through the per-school Data Explorer editor.
 *
 * Deliberately NOT using the BelongsToSchool global scope: this is a superadmin-only
 * audit table and the explorer is root-admin gated, so writes/reads happen with the
 * school id passed explicitly. Captures the full before/after of every change.
 */
class SchoolDataEdit extends Model
{
    public const UPDATED_AT = null; // immutable log — only created_at

    protected $fillable = [
        'school_id', 'target_table', 'target_pk', 'operation',
        'before', 'after', 'changed_columns', 'reason',
        'performed_by', 'ip', 'user_agent',
    ];

    protected $casts = [
        'before'          => 'array',
        'after'           => 'array',
        'changed_columns' => 'array',
        'created_at'      => 'datetime',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function performer()
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
