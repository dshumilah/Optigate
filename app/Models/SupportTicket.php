<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupportTicket extends Model
{
    use HasFactory;

    protected $table = 'support_tickets';

    protected $fillable = [
        'ticket_no',
        'erp_person_id',
        'name',
        'reg_no',
        'email',
        'phone',
        'category',
        'subject',
        'description',
        'status',
    ];

    public function person()
    {
        return $this->belongsTo(ErpPerson::class, 'erp_person_id');
    }
}
