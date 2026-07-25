<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionOrder extends Model
{
    // BelongsToSchool applies SchoolScope: a Group/Branch admin must only ever
    // see the subscription invoices of the schools assigned to them. Root
    // superadmins and unauthenticated contexts (webhooks, scheduled commands)
    // are exempt by the scope itself, so billing callbacks are unaffected.
    use HasFactory, BelongsToSchool;

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = [];

    protected $casts = [
        'payload' => 'array',
    ];

    /**
     * Get the school that this order belongs to.
     */
    public function school()
    {
        return $this->belongsTo(School::class);
    }

    /**
     * Get the plan that was purchased in this order.
     */
    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * Get the subscription record created from this order.
     */
    public function subscription()
    {
        return $this->hasOne(Subscription::class, 'provider_payment_id', 'provider_payment_id');
    }
}
