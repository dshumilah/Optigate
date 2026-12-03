@extends('layouts.app')

@section('title', 'Quote ' . $quote->reference_no . ' | Minari Logistics Limited')

@section('content')
<section class="py-12 bg-slate-50 min-h-[75vh]">
    <div class="max-w-3xl mx-auto px-4 sm:px-6">

        @if(session('success'))
            <div class="mb-6 bg-blue-50 text-[#002068] border border-blue-200 p-4 rounded-xl text-sm font-medium no-print">
                {{ session('success') }}
            </div>
        @endif

        <div class="flex items-center justify-between gap-4 mb-6 no-print">
            <a href="{{ route('home') }}" class="text-sm font-semibold text-slate-600 hover:text-[#002068]">
                &larr; Back to Home
            </a>
            <button type="button"
                    onclick="window.print()"
                    class="bg-[#002068] hover:bg-[#0084D6] text-white font-semibold text-xs px-4 py-2.5 rounded-lg transition">
                Print / Save PDF
            </button>
        </div>

        <!-- Branded Quote Card -->
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
            <div class="h-1.5 w-full bg-gradient-to-r from-[#002068] via-[#0084D6] to-[#FF8A00]"></div>
            <div class="p-6 sm:p-8 space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-slate-200">
                    <div class="flex items-center gap-3.5">
                        <img src="{{ asset('images/minari.png') }}" alt="Minari Logistics" class="w-12 h-12 object-contain">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-[#0084D6]">Quote Summary</p>
                            <h1 class="text-xl font-extrabold text-[#002068]">Minari Logistics Limited</h1>
                        </div>
                    </div>
                    <div class="sm:text-right">
                        <span class="text-xs text-slate-500 block">Reference Number</span>
                        <span class="text-lg font-extrabold text-[#002068]">{{ $quote->reference_no }}</span>
                        <span class="block text-xs text-[#FF8A00] font-semibold mt-0.5">Status: {{ $quote->status }}</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm">
                    <div>
                        <h2 class="text-xs font-bold uppercase text-slate-400 mb-2">Client Details</h2>
                        <p class="font-bold text-slate-900">{{ $quote->company_name }}</p>
                        <p class="text-slate-600">{{ $quote->contact_name }}</p>
                        <p class="text-slate-600">{{ $quote->phone }}</p>
                        <p class="text-slate-600">{{ $quote->email }}</p>
                    </div>

                    <div>
                        <h2 class="text-xs font-bold uppercase text-slate-400 mb-2">Transport Details</h2>
                        <p class="text-slate-700"><span class="text-slate-500">Service:</span> <strong class="text-[#002068]">{{ $quote->service_label }}</strong></p>
                        <p class="text-slate-700"><span class="text-slate-500">Quantity / Cargo:</span> {{ $quote->cargo_description }}</p>
                        <p class="text-slate-700"><span class="text-slate-500">Route:</span> {{ $quote->pickup_location }} &rarr; {{ $quote->delivery_location }}</p>
                        <p class="text-slate-700"><span class="text-slate-500">Needed by:</span> {{ optional($quote->pickup_date)->format('d M Y') }}</p>
                    </div>
                </div>

                @if($quote->special_instructions)
                    <div class="pt-4 border-t border-slate-200 text-sm">
                        <span class="text-xs font-bold uppercase text-slate-400 block mb-1">Notes</span>
                        <p class="text-slate-700">{{ $quote->special_instructions }}</p>
                    </div>
                @endif

                @if($quote->final_quoted_kes)
                    <div class="bg-slate-50 p-5 rounded-xl border border-slate-200 flex items-center justify-between">
                        <span class="text-sm font-bold text-slate-700">Confirmed Quote Amount</span>
                        <span class="text-xl font-extrabold text-[#002068]">KES {{ number_format($quote->final_quoted_kes, 0) }}</span>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
