<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportUnit extends Model
{
    protected $fillable = ['name', 'report_division_id'];
    public function division() { return $this->belongsTo(ReportDivision::class, 'report_division_id'); }
}
