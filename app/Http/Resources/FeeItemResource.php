<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FeeItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->feeType->name,
            'due_date' => $this->due_date ? $this->due_date->format('d M, Y') : null,
            'amount' => (float) $this->amount,
            'discount_amount' => (float) $this->discount_amount,
            'fine_amount' => (float) $this->fine_amount,
            'paid_amount' => (float) $this->paid_amount,
            'due_amount' => (float) $this->due_amount,
            'status' => $this->status,
        ];
    }
}