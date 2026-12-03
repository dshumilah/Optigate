<?php

namespace App\Http\Controllers;

use App\Models\QuoteRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class QuoteController extends Controller
{
    /**
     * Display the Minari Logistics website & quote-request form.
     */
    public function index()
    {
        $services = [
            [
                'key' => 'bulk_cement',
                'title' => 'Bulk cement',
                'description' => 'Pneumatic bulker tankers that deliver loose cement straight from the plant to your silo or batching site, with no bags and less waste.',
                'audience' => 'Contractors, batching plants',
            ],
            [
                'key' => 'mobile_fixed_concrete',
                'title' => 'Mobile concrete',
                'description' => 'Truck-mounted mixers that bring fresh concrete to your pour, mixed to your specified grade.',
                'audience' => 'Building sites, road works',
            ],
            [
                'key' => 'containerized',
                'title' => 'Containerized services',
                'description' => '20ft and 40ft container haulage from port, depot or ICD to your warehouse and back.',
                'audience' => 'Importers, exporters',
            ],
            [
                'key' => 'dry_cargo',
                'title' => 'Dry cargo',
                'description' => 'Palletised and loose dry goods moved on covered and flatbed trucks with careful loading.',
                'audience' => 'Manufacturers, distributors',
            ],
            [
                'key' => 'general_transport',
                'title' => 'General transportation',
                'description' => 'Everything else that needs a reliable truck and a driver who knows the route.',
                'audience' => 'Businesses of any size',
            ],
        ];

        $fleet = [
            [
                'title' => 'Bulk cement tanker',
                'spec' => '35T – 45T pneumatic V-tanker with pressurized silo discharge',
                'image' => 'images/fleet_bulk_cement.jpg',
                'service_key' => 'bulk_cement',
            ],
            [
                'title' => 'Mobile concrete mixer',
                'spec' => '8m³ – 12m³ transit drum mixer for site concrete pours',
                'image' => 'images/fleet_concrete_mixer.jpg',
                'service_key' => 'mobile_fixed_concrete',
            ],
            [
                'title' => 'Container trailer',
                'spec' => '20ft & 40ft skeletal and flatbed trailers for port & ICD haulage',
                'image' => 'images/fleet_container_trailer.jpg',
                'service_key' => 'containerized',
            ],
        ];

        $steps = [
            [
                'step' => '01',
                'title' => 'Request',
                'description' => 'Send the form or a WhatsApp message with load, route and date.',
            ],
            [
                'step' => '02',
                'title' => 'Confirm',
                'description' => 'We send a price and a truck allocation, usually the same day.',
            ],
            [
                'step' => '03',
                'title' => 'Dispatch',
                'description' => 'Your driver loads and you get status updates on the way.',
            ],
            [
                'step' => '04',
                'title' => 'Delivered',
                'description' => 'Signed delivery note and invoice follow right after offloading.',
            ],
        ];

        return view('home', compact('services', 'fleet', 'steps'));
    }

    /**
     * Store a new Quote Request from either the compact form or full form.
     */
    public function store(Request $request)
    {
        if ($request->filled('name_and_phone') && !$request->filled('contact_name')) {
            $parts = array_map('trim', explode(',', $request->input('name_and_phone'), 2));
            $contactName = $parts[0] !== '' ? $parts[0] : 'Client Inquiry';
            $phone = $parts[1] ?? $parts[0];
            $request->merge([
                'contact_name' => $contactName,
                'company_name' => $request->input('company_name', $contactName),
                'phone'        => $phone,
                'email'        => $request->input('email', 'client@minari.example'),
            ]);
        }

        if ($request->filled('quantity') && !$request->filled('cargo_description')) {
            $qtyText = trim((string) $request->input('quantity'));
            preg_match('/(\d+(\.\d+)?)/', $qtyText, $matches);
            $parsedTons = isset($matches[1]) ? (float) $matches[1] : 30;

            $request->merge([
                'cargo_description' => $qtyText,
                'weight_tons'       => $parsedTons > 0 ? $parsedTons : 30,
            ]);
        }

        $validated = $request->validate([
            'company_name'          => 'required|string|max:150',
            'contact_name'          => 'required|string|max:120',
            'email'                 => 'nullable|email|max:150',
            'phone'                 => 'required|string|max:60',
            'service_type'          => 'required|in:bulk_cement,dry_cargo,mobile_fixed_concrete,containerized,general_transport',
            'cargo_description'     => 'required|string|max:255',
            'weight_tons'           => 'nullable|numeric|min:1|max:5000',
            'truck_count'           => 'nullable|integer|min:1|max:100',
            'container_size'        => 'nullable|string|max:40',
            'pickup_location'       => 'required|string|max:160',
            'delivery_location'     => 'required|string|max:160',
            'estimated_distance_km' => 'nullable|integer|min:5|max:5000',
            'pickup_date'           => 'required|date',
            'frequency'             => 'nullable|in:spot,weekly,monthly_contract,project',
            'plus_addons'           => 'nullable|array',
            'plus_addons.*'         => 'string|max:60',
            'special_instructions'  => 'nullable|string|max:1500',
        ]);

        $weightTons = (float) ($validated['weight_tons'] ?? 30);
        $truckCount = (int) ($validated['truck_count'] ?? 1);
        $distanceKm = (int) ($validated['estimated_distance_km'] ?? 250);
        $frequency  = $validated['frequency'] ?? 'spot';
        $addons     = $validated['plus_addons'] ?? [];

        $estimate = $this->calculateEstimate(
            $validated['service_type'],
            $distanceKm,
            $truckCount,
            $weightTons,
            $addons,
            $frequency
        );

        $referenceNo = 'MNL-' . date('Y') . '-' . strtoupper(Str::random(2)) . rand(100, 999);

        $quote = QuoteRequest::create([
            'reference_no'          => $referenceNo,
            'company_name'          => $validated['company_name'],
            'contact_name'          => $validated['contact_name'],
            'email'                 => $validated['email'] ?? 'client@minari.example',
            'phone'                 => $validated['phone'],
            'service_type'          => $validated['service_type'],
            'cargo_description'     => $validated['cargo_description'],
            'weight_tons'           => $weightTons,
            'truck_count'           => $truckCount,
            'container_size'        => $validated['container_size'] ?? null,
            'pickup_location'       => $validated['pickup_location'],
            'delivery_location'     => $validated['delivery_location'],
            'estimated_distance_km' => $distanceKm,
            'pickup_date'           => $validated['pickup_date'],
            'frequency'             => $frequency,
            'plus_addons'           => $addons,
            'special_instructions'  => $validated['special_instructions'] ?? null,
            'estimated_min_kes'     => $estimate['min_kes'],
            'estimated_max_kes'     => $estimate['max_kes'],
            'status'                => 'Pending',
        ]);

        return redirect()
            ->route('quote.show', ['reference' => $quote->reference_no])
            ->with('success', 'Quote request sent! We will reply on WhatsApp or email with a price and truck allocation.');
    }

    public function show(string $reference)
    {
        $quote = QuoteRequest::where('reference_no', $reference)->firstOrFail();

        return view('quote-show', compact('quote'));
    }

    public function track(Request $request)
    {
        $query = trim((string) $request->query('q', ''));
        $quotes = collect();

        if ($query !== '') {
            $quotes = QuoteRequest::where('reference_no', 'like', "%{$query}%")
                ->orWhere('phone', 'like', "%{$query}%")
                ->orWhere('email', 'like', "%{$query}%")
                ->orWhere('company_name', 'like', "%{$query}%")
                ->latest()
                ->take(10)
                ->get();
        }

        return view('quote-track', compact('quotes', 'query'));
    }

    public function adminIndex(Request $request)
    {
        $statusFilter = $request->query('status');
        $serviceFilter = $request->query('service_type');

        $query = QuoteRequest::query()->latest();

        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }
        if ($serviceFilter) {
            $query->where('service_type', $serviceFilter);
        }

        $quotes = $query->get();

        $stats = [
            'total'    => QuoteRequest::count(),
            'pending'  => QuoteRequest::where('status', 'Pending')->count(),
            'quoted'   => QuoteRequest::where('status', 'Quoted')->count(),
            'approved' => QuoteRequest::where('status', 'Approved')->count(),
        ];

        return view('admin-quotes', compact('quotes', 'stats', 'statusFilter', 'serviceFilter'));
    }

    public function adminUpdate(Request $request, int $id)
    {
        $quote = QuoteRequest::findOrFail($id);

        $validated = $request->validate([
            'status'           => 'required|in:Pending,Reviewed,Quoted,Approved,Completed',
            'final_quoted_kes' => 'nullable|numeric|min:0',
            'admin_notes'      => 'nullable|string|max:1000',
        ]);

        $quote->update($validated);

        return redirect()
            ->route('admin.quotes')
            ->with('success', "Quote {$quote->reference_no} updated.");
    }

    private function calculateEstimate(
        string $serviceType,
        int $distanceKm,
        int $truckCount,
        float $weightTons,
        array $addons,
        string $frequency
    ): array {
        $perKmRates = [
            'bulk_cement'           => 310,
            'dry_cargo'             => 255,
            'mobile_fixed_concrete' => 340,
            'containerized'         => 265,
            'general_transport'     => 230,
        ];

        $baseFixedPerTruck = [
            'bulk_cement'           => 22000,
            'dry_cargo'             => 15000,
            'mobile_fixed_concrete' => 28000,
            'containerized'         => 18000,
            'general_transport'     => 14000,
        ];

        $ratePerKm = $perKmRates[$serviceType] ?? 250;
        $fixedBase = $baseFixedPerTruck[$serviceType] ?? 15000;

        $subtotal = ($fixedBase + ($distanceKm * $ratePerKm)) * max(1, $truckCount);

        $minKes = round(($subtotal * 0.93) / 500) * 500;
        $maxKes = round(($subtotal * 1.08) / 500) * 500;

        return [
            'min_kes' => max(15000, $minKes),
            'max_kes' => max(20000, $maxKes),
        ];
    }
}
