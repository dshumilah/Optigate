@extends('layouts.app')

@section('title', 'Track Quote | Minari Logistics Limited')

@section('content')
<section class="py-14 bg-slate-50 min-h-[75vh]">
    <div class="max-w-3xl mx-auto px-4 sm:px-6">

        <div class="mb-8">
            <h1 class="text-2xl font-bold text-slate-900">Track Your Quote</h1>
            <p class="text-sm text-slate-600 mt-1">
                Enter your reference number, company name, or phone number below.
            </p>
        </div>

        <form action="{{ route('quote.track') }}" method="GET" class="bg-white p-5 rounded-xl border border-slate-200 mb-6">
            <div class="flex flex-col sm:flex-row gap-3">
                <input type="text"
                       name="q"
                       value="{{ $query }}"
                       required
                       placeholder="e.g. MNL-2026-BC104 or company name"
                       class="flex-1 rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-blue-900">
                <button type="submit" class="bg-blue-900 hover:bg-blue-800 text-white font-medium text-sm px-6 py-2.5 rounded-lg transition">
                    Search
                </button>
            </div>
        </form>

        @if($query !== '')
            @if($quotes->isEmpty())
                <div class="bg-white rounded-xl border border-slate-200 p-6 text-center text-sm text-slate-600">
                    No quote found matching "{{ $query }}".
                </div>
            @else
                <div class="space-y-3">
                    @foreach($quotes as $quote)
                        <div class="bg-white rounded-xl border border-slate-200 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-blue-900 text-sm">{{ $quote->reference_no }}</span>
                                    <span class="text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">{{ $quote->status }}</span>
                                </div>
                                <p class="font-semibold text-slate-900 text-sm mt-1">{{ $quote->company_name }} &mdash; {{ $quote->service_label }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $quote->pickup_location }} &rarr; {{ $quote->delivery_location }}</p>
                            </div>
                            <a href="{{ route('quote.show', ['reference' => $quote->reference_no]) }}"
                               class="text-xs font-semibold text-blue-900 hover:underline shrink-0">
                                View Quote &rarr;
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif

    </div>
</section>
@endsection
