<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportDivision extends Model
{
    protected $fillable = ['name'];
    public function units() { return $this->hasMany(ReportUnit::class); }
}
