<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReportCardExam extends Model
{
    use HasFactory;
    public $timestamps = false;
    protected $fillable = ['report_card_setup_id', 'exam_id'];
}