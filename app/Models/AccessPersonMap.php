<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AccessPersonMap extends Model
{
    use HasFactory;

    protected $table = 'access_person_map';

    protected $fillable = [
        'erp_person_id',
        'zk_person_id',
        'stack_type',
        'last_state',
        'last_synced_at',
        'last_error',
    ];

    protected $casts = [
        'last_synced_at' => 'datetime',
    ];

    public function person()
    {
        return $this->belongsTo(ErpPerson::class, 'erp_person_id');
    }
}
