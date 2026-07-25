<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmsGateway extends Model
{
    use HasFactory;
    protected $guarded = [];
    protected $casts = [
        'is_active' => 'boolean',
        'is_platform_default' => 'boolean',
    ];

    public function getCredentialsAttribute($value)
    {
        if (empty($value)) {
            return [];
        }
        
        try {
            $decrypted = \Illuminate\Support\Facades\Crypt::decrypt($value);
            return is_array($decrypted) ? $decrypted : json_decode($decrypted, true) ?? [];
        } catch (\Throwable $e) {
            // If decryption fails, check if it's plain JSON (legacy data)
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
            
            // Return empty array to prevent 500 errors so user can update it
            return [];
        }
    }

    public function setCredentialsAttribute($value)
    {
        $this->attributes['credentials'] = \Illuminate\Support\Facades\Crypt::encrypt(
            is_array($value) ? $value : json_decode($value, true) ?? []
        );
    }
}