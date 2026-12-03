@extends('layouts.app')

@section('title', 'Minari Logistics | Cement and cargo, on site and on time')

@section('content')

<!-- BRANDED HERO + FEATURED FLEET IMAGE + "GET A QUOTE TODAY" FORM -->
<section id="quote-system" class="py-12 lg:py-16 bg-slate-50 border-b border-slate-200">
    <div class="max-w-6xl mx-auto px-4 sm:px-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">

            <!-- Left Column: Headline, Intro & Featured Branded Hero Image -->
            <div class="lg:col-span-7 space-y-6">
                <div>
                    <div class="inline-flex items-center gap-3 bg-white border border-slate-200 rounded-full pr-4 pl-2 py-1 shadow-sm mb-4">
                        <img src="{{ asset('images/minari.png') }}" alt="Minari Logistics" class="w-6 h-6 object-contain">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#002068]">
                            Minari Logistics Limited
                        </span>
                    </div>

                    <h1 class="text-3xl sm:text-5xl font-extrabold text-[#002068] tracking-tight leading-[1.12]">
                        Cement and cargo, on site and on time.
                    </h1>

                    <div class="h-1 w-20 bg-[#FF8A00] rounded-full mt-4 mb-4"></div>

                    <p class="text-base sm:text-lg text-slate-600 leading-relaxed">
                        Bulk cement tankers, mobile concrete mixers, containers and general haulage for contractors, distributors and importers across Kenya.
                    </p>

                    <div class="mt-6 flex flex-wrap items-center gap-3.5">
                        <a href="#quote-form-card"
                           onclick="document.getElementById('pickup_location').focus()"
                           class="bg-[#FF8A00] hover:bg-[#e67c00] text-white font-bold text-sm px-6 py-3 rounded-lg shadow-sm transition">
                            Request a quote
                        </a>
                        <a href="#services"
                           class="bg-white hover:bg-slate-100 text-[#002068] font-semibold text-sm px-6 py-3 rounded-lg border border-slate-300 transition">
                            See what we move
                        </a>
                    </div>
                </div>

                <!-- Featured Hero Fleet Showcase Image -->
                <div class="rounded-2xl overflow-hidden border border-slate-200 shadow-md bg-white">
                    <img src="{{ asset('images/minari_hero_banner.jpg') }}"
                         alt="Minari Logistics Limited Branded Fleet — Bulk Cement Tanker, Concrete Mixer & Container Trailer"
                         class="w-full h-64 sm:h-80 object-cover object-bottom">
                    <div class="px-5 py-3 bg-white border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
                        <span class="font-semibold text-[#002068]">Minari Logistics Fleet Division</span>
                        <span>Bulk Cement &bull; Mobile Concrete &bull; Container Haulage &bull; Dry Cargo</span>
                    </div>
                </div>
            </div>

            <!-- Right Column: "Get a quote today" Compact Branded Form Card -->
            <div id="quote-form-card" class="lg:col-span-5 lg:sticky lg:top-24">
                <div class="bg-white rounded-2xl border border-slate-200 shadow-md overflow-hidden">
                    <div class="h-1.5 w-full bg-gradient-to-r from-[#002068] via-[#0084D6] to-[#FF8A00]"></div>
                    <div class="p-6 sm:p-7">
                        <div class="flex items-center justify-between gap-3 mb-1">
                            <h2 class="text-xl font-extrabold text-[#002068]">Get a quote today</h2>
                            <img src="{{ asset('images/minari.png') }}" alt="Minari" class="w-9 h-9 object-contain">
                        </div>
                        <p class="text-sm text-slate-500 mb-5">
                            Tell us what you're moving. We reply on WhatsApp or email.
                        </p>

                        @if ($errors->any())
                            <div class="mb-5 bg-slate-100 border border-slate-300 text-slate-800 p-3.5 rounded-lg text-xs">
                                <ul class="list-disc list-inside space-y-0.5">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form action="{{ route('quote.store') }}" method="POST" class="space-y-4">
                            @csrf

                            <!-- Service -->
                            <div>
                                <label for="service_type" class="block text-xs font-bold text-[#002068] mb-1">Service</label>
                                <select name="service_type"
                                        id="service_type"
                                        required
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#0084D6] outline-none">
                                    <option value="bulk_cement" {{ old('service_type') === 'bulk_cement' ? 'selected' : '' }}>Bulk cement</option>
                                    <option value="mobile_fixed_concrete" {{ old('service_type') === 'mobile_fixed_concrete' ? 'selected' : '' }}>Mobile concrete</option>
                                    <option value="containerized" {{ old('service_type') === 'containerized' ? 'selected' : '' }}>Containerized services</option>
                                    <option value="dry_cargo" {{ old('service_type') === 'dry_cargo' ? 'selected' : '' }}>Dry cargo</option>
                                    <option value="general_transport" {{ old('service_type') === 'general_transport' ? 'selected' : '' }}>General transportation</option>
                                </select>
                            </div>

                            <!-- Pickup & Delivery Site -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label for="pickup_location" class="block text-xs font-bold text-[#002068] mb-1">Pickup</label>
                                    <input type="text"
                                           name="pickup_location"
                                           id="pickup_location"
                                           required
                                           value="{{ old('pickup_location') }}"
                                           placeholder="e.g. Athi River"
                                           class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#0084D6] outline-none">
                                </div>

                                <div>
                                    <label for="delivery_location" class="block text-xs font-bold text-[#002068] mb-1">Delivery site</label>
                                    <input type="text"
                                           name="delivery_location"
                                           id="delivery_location"
                                           required
                                           value="{{ old('delivery_location') }}"
                                           placeholder="e.g. Kisumu"
                                           class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#0084D6] outline-none">
                                </div>
                            </div>

                            <!-- Quantity & Needed By -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label for="quantity" class="block text-xs font-bold text-[#002068] mb-1">Quantity</label>
                                    <input type="text"
                                           name="quantity"
                                           id="quantity"
                                           required
                                           value="{{ old('quantity') }}"
                                           placeholder="e.g. 30 tonnes"
                                           class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#0084D6] outline-none">
                                </div>

                                <div>
                                    <label for="pickup_date" class="block text-xs font-bold text-[#002068] mb-1">Needed by</label>
                                    <input type="date"
                                           name="pickup_date"
                                           id="pickup_date"
                                           required
                                           value="{{ old('pickup_date', now()->addDays(2)->toDateString()) }}"
                                           class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#0084D6] outline-none">
                                </div>
                            </div>

                            <!-- Name and Phone -->
                            <div>
                                <label for="name_and_phone" class="block text-xs font-bold text-[#002068] mb-1">Name and phone</label>
                                <input type="text"
                                       name="name_and_phone"
                                       id="name_and_phone"
                                       required
                                       value="{{ old('name_and_phone') }}"
                                       placeholder="Jane, 07xx xxx xxx"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#0084D6] outline-none">
                            </div>

                            <div class="pt-1">
                                <button type="submit" class="w-full bg-[#002068] hover:bg-[#0084D6] text-white font-bold text-sm py-3.5 rounded-lg transition shadow-sm">
                                    Send quote request
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- SECTION: WHAT WE MOVE -->
<section id="services" class="py-16 bg-white border-b border-slate-200">
    <div class="max-w-6xl mx-auto px-4 sm:px-6">
        <div class="max-w-2xl mb-10">
            <h2 class="text-2xl sm:text-3xl font-extrabold text-[#002068]">What we move</h2>
            <p class="text-sm sm:text-base text-slate-600 mt-2">
                Five services, one dispatch desk. Call or message once and we match the right truck to your load.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($services as $service)
                <div class="p-6 rounded-xl border border-slate-200 bg-white hover:border-[#0084D6] transition flex flex-col justify-between">
                    <div>
                        <div class="w-8 h-1 bg-[#FF8A00] rounded-full mb-3"></div>
                        <h3 class="text-base font-bold text-[#002068]">
                            {{ $service['title'] }}
                        </h3>
                        <p class="text-sm text-slate-600 mt-2 leading-relaxed">
                            {{ $service['description'] }}
                        </p>
                    </div>
                    <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-slate-500">
                            {{ $service['audience'] }}
                        </span>
                        <button type="button"
                                onclick="selectService('{{ $service['key'] }}')"
                                class="text-xs font-bold text-[#0084D6] hover:text-[#002068]">
                            Quote &rarr;
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- SECTION: OUR FLEET (WITH BRANDED FLEET IMAGES) -->
<section id="fleet" class="py-16 bg-slate-50 border-b border-slate-200">
    <div class="max-w-6xl mx-auto px-4 sm:px-6">
        <div class="max-w-2xl mb-10">
            <h2 class="text-2xl sm:text-3xl font-extrabold text-[#002068]">Our fleet</h2>
            <p class="text-sm text-slate-600 mt-2">
                Dedicated bulk cement tankers, transit concrete mixers, and container trailers ready for dispatch across Kenya.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach($fleet as $unit)
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm hover:shadow-md transition group flex flex-col justify-between">
                    <div>
                        <div class="h-56 bg-slate-100 border-b border-slate-200 overflow-hidden">
                            <img src="{{ asset($unit['image']) }}"
                                 alt="{{ $unit['title'] }}"
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                        </div>
                        <div class="p-5">
                            <h3 class="text-base font-bold text-[#002068]">{{ $unit['title'] }}</h3>
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">{{ $unit['spec'] }}</p>
                        </div>
                    </div>
                    <div class="px-5 pb-5">
                        <button type="button"
                                onclick="selectService('{{ $unit['service_key'] }}')"
                                class="text-xs font-bold text-[#0084D6] hover:text-[#002068]">
                            Request this truck &rarr;
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- SECTION: HOW A DELIVERY WORKS -->
<section id="how-it-works" class="py-16 bg-white">
    <div class="max-w-6xl mx-auto px-4 sm:px-6">
        <div class="max-w-2xl mb-10">
            <h2 class="text-2xl sm:text-3xl font-extrabold text-[#002068]">How a delivery works</h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach($steps as $item)
                <div class="p-6 rounded-xl border border-slate-200 bg-slate-50/70">
                    <span class="inline-block text-xs font-extrabold text-[#FF8A00] bg-orange-50 border border-orange-200 px-2.5 py-0.5 rounded">
                        {{ $item['step'] }}
                    </span>
                    <h3 class="text-base font-bold text-[#002068] mt-3">{{ $item['title'] }}</h3>
                    <p class="text-sm text-slate-600 mt-1.5 leading-relaxed">
                        {{ $item['description'] }}
                    </p>
                </div>
            @endforeach
        </div>
    </div>
</section>

@endsection

@push('scripts')
<script>
    function selectService(serviceKey) {
        const select = document.getElementById('service_type');
        if (select) {
            select.value = serviceKey;
        }
        const formCard = document.getElementById('quote-form-card');
        if (formCard) {
            formCard.scrollIntoView({ behavior: 'smooth' });
            setTimeout(() => {
                const pickup = document.getElementById('pickup_location');
                if (pickup) pickup.focus();
            }, 400);
        }
    }
</script>
@endpush
