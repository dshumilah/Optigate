<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GateVisitor extends Model
{
    use HasFactory;

    protected $table = 'gate_visitors';

    protected $fillable = [
        'name',
        'id_number',
        'phone',
        'organization',
        'host_name',
        'purpose',
        'gate_allowed',
        'pass_code',
        'valid_until',
        'status',
        'check_in_at',
        'check_out_at',
    ];

    protected $casts = [
        'valid_until' => 'datetime',
        'check_in_at' => 'datetime',
        'check_out_at' => 'datetime',
    ];

    public static function generatePassCode(): string
    {
        $year = date('Y');
        $random = strtoupper(substr(uniqid(), -4));
        return "VIS-{$year}-{$random}";
    }
}
