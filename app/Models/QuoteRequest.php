<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuoteRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference_no',
        'company_name',
        'contact_name',
        'email',
        'phone',
        'service_type',
        'cargo_description',
        'weight_tons',
        'truck_count',
        'container_size',
        'pickup_location',
        'delivery_location',
        'estimated_distance_km',
        'pickup_date',
        'frequency',
        'plus_addons',
        'special_instructions',
        'estimated_min_kes',
        'estimated_max_kes',
        'final_quoted_kes',
        'status',
        'admin_notes',
    ];

    protected $casts = [
        'plus_addons' => 'array',
        'pickup_date' => 'date',
        'weight_tons' => 'decimal:2',
        'estimated_min_kes' => 'decimal:2',
        'estimated_max_kes' => 'decimal:2',
        'final_quoted_kes' => 'decimal:2',
    ];

    public static function serviceLabels(): array
    {
        return [
            'bulk_cement' => 'Bulk Cement Transportation (Pneumatic Tanker)',
            'dry_cargo' => 'Dry Cargo Transportation (Flatbed / Enclosed)',
            'mobile_fixed_concrete' => 'Mobile & Fixed Concrete Solutions',
            'containerized' => 'Containerized Services (20ft / 40ft Haulage)',
            'general_transport' => 'General & Project Transportation',
        ];
    }

    public function getServiceLabelAttribute(): string
    {
        return self::serviceLabels()[$this->service_type] ?? ucfirst(str_replace('_', ' ', $this->service_type));
    }
}
