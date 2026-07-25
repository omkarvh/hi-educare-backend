<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FeeInvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'invoice_title' => $this->feeGroup?->name ?? 'Custom Fee',
            'total_amount' => (float) $this->total_amount,
            'discount_amount' => (float) $this->discount_amount,
            'fine_amount' => (float) $this->items->sum('fine_amount'),
            'paid_amount' => (float) $this->paid_amount,
            'due_amount' => (float) $this->due_amount,
            'status' => $this->status,
            'items' => FeeItemResource::collection($this->whenLoaded('items')),
        ];
    }
}