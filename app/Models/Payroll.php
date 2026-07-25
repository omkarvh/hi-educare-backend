<?php
namespace App\Models;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    use HasFactory, BelongsToSchool;
    protected $fillable = ['month', 'year', 'status'];
    public function items() { return $this->hasMany(PayrollItem::class); }
}