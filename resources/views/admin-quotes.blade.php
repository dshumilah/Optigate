@extends('layouts.app')

@section('title', 'Admin Quotes | Minari Logistics Limited')

@section('content')
<section class="py-12 bg-slate-50 min-h-[80vh]">
    <div class="max-w-6xl mx-auto px-4 sm:px-6">

        <div class="flex items-center justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Minari Plus Quote-Request Management Portal</h1>
                <p class="text-sm text-slate-600 mt-0.5">Manage client quote requests ({{ $stats['total'] }} total).</p>
            </div>
            <a href="{{ route('home') }}#quote-system" class="bg-blue-900 hover:bg-blue-800 text-white font-medium text-xs px-4 py-2.5 rounded-lg transition">
                + New Quote
            </a>
        </div>

        @if(session('success'))
            <div class="mb-6 bg-blue-50 text-blue-900 border border-blue-200 p-3.5 rounded-xl text-sm">
                {{ session('success') }}
            </div>
        @endif

        <div class="space-y-4">
            @foreach($quotes as $quote)
                <div class="bg-white rounded-xl border border-slate-200 p-5 grid grid-cols-1 lg:grid-cols-12 gap-5 items-center">
                    <div class="lg:col-span-4">
                        <div class="flex items-center gap-2">
                            <a href="{{ route('quote.show', ['reference' => $quote->reference_no]) }}" class="font-bold text-blue-900 hover:underline text-sm">
                                {{ $quote->reference_no }}
                            </a>
                            <span class="text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">{{ $quote->status }}</span>
                        </div>
                        <p class="font-semibold text-slate-900 text-sm mt-1">{{ $quote->company_name }}</p>
                        <p class="text-xs text-slate-500">{{ $quote->contact_name }} &bull; {{ $quote->phone }}</p>
                    </div>

                    <div class="lg:col-span-4 text-xs text-slate-600 space-y-1">
                        <p class="font-semibold text-slate-900">{{ $quote->service_label }}</p>
                        <p>{{ $quote->cargo_description }}</p>
                        <p>{{ $quote->pickup_location }} &rarr; {{ $quote->delivery_location }} ({{ $quote->truck_count }} Truck, {{ number_format($quote->weight_tons, 0) }}T)</p>
                    </div>

                    <div class="lg:col-span-4">
                        <form action="{{ route('admin.quotes.update', $quote->id) }}" method="POST" class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                            @csrf
                            <select name="status" class="rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white">
                                @foreach(['Pending', 'Reviewed', 'Quoted', 'Approved', 'Completed'] as $st)
                                    <option value="{{ $st }}" {{ $quote->status === $st ? 'selected' : '' }}>{{ $st }}</option>
                                @endforeach
                            </select>
                            <input type="number"
                                   name="final_quoted_kes"
                                   value="{{ $quote->final_quoted_kes }}"
                                   placeholder="Quote KES"
                                   class="w-28 rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white">
                            <button type="submit" class="bg-slate-900 hover:bg-blue-900 text-white font-medium text-xs px-3.5 py-2 rounded-lg transition">
                                Save
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

    </div>
</section>
@endsection
