<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Minari Logistics | Cement and cargo, on site and on time')</title>
    <meta name="description" content="Minari Logistics Limited — Bulk cement tankers, mobile concrete mixers, containers and general haulage for contractors, distributors and importers across Kenya.">
    <link rel="icon" type="image/png" href="{{ asset('images/minari.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Inter"', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        minari: {
                            navy: '#002068',
                            sky: '#0084D6',
                            orange: '#FF8A00',
                        }
                    }
                }
            }
        }
    </script>

    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; }
        }
    </style>
</head>
<body class="bg-white text-slate-900 font-sans antialiased flex flex-col min-h-screen">

    <!-- Top Brand Accent Line matching the Minari Logo (Navy -> Sky -> Orange) -->
    <div class="h-1 w-full bg-gradient-to-r from-[#002068] via-[#0084D6] to-[#FF8A00] no-print"></div>

    <!-- Clean Branded Header Navigation -->
    <header class="bg-white sticky top-0 z-40 border-b border-slate-200/90 no-print">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-20 flex items-center justify-between">
            <!-- Official Minari Logistics Logo -->
            <a href="{{ route('home') }}" class="flex items-center gap-3.5 group">
                <img src="{{ asset('images/minari.png') }}"
                     alt="Minari Logistics Logo"
                     class="h-14 w-14 object-contain rounded-lg">
                <div class="leading-tight">
                    <span class="block text-xl font-extrabold tracking-wide text-[#002068]">MINARI</span>
                    <span class="block text-[11px] font-bold tracking-[0.25em] text-[#0084D6] uppercase">LOGISTICS</span>
                </div>
            </a>

            <!-- Navigation Links -->
            <nav class="hidden md:flex items-center gap-7 text-sm font-semibold text-slate-600">
                <a href="{{ route('home') }}#services" class="hover:text-[#002068] transition">Services</a>
                <a href="{{ route('home') }}#fleet" class="hover:text-[#002068] transition">Fleet</a>
                <a href="{{ route('home') }}#how-it-works" class="hover:text-[#002068] transition">How it works</a>
                <a href="{{ route('home') }}#contact" class="hover:text-[#002068] transition">Contact</a>
                <a href="{{ route('presentation') }}" class="text-[#FF8A00] hover:text-[#002068] font-bold transition flex items-center gap-1">
                    <span>&#9654; Presentation Video</span>
                </a>
            </nav>

            <!-- Right CTA -->
            <div class="flex items-center gap-3">
                <a href="https://wa.me/254700000000?text={{ urlencode('Hello Minari Logistics, I would like to request a transport quote.') }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="inline-flex items-center gap-2 bg-[#002068] hover:bg-[#0084D6] text-white font-semibold text-sm px-4 py-2.5 rounded-lg transition shadow-sm">
                    <span>WhatsApp us</span>
                </a>
            </div>
        </div>
    </header>

    <!-- Main Page Content -->
    <main class="flex-grow">
        @yield('content')
    </main>

    <!-- Clean Branded Footer / Contact Section -->
    <footer id="contact" class="bg-[#002068] text-slate-200 no-print">
        <div class="h-1 w-full bg-[#FF8A00]"></div>
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-14">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-10">
                <!-- Col 1: Brand & Summary -->
                <div>
                    <div class="flex items-center gap-3 mb-3">
                        <div class="bg-white p-1.5 rounded-lg inline-flex">
                            <img src="{{ asset('images/minari.png') }}" alt="Minari Logistics" class="h-10 w-10 object-contain">
                        </div>
                        <div>
                            <h3 class="text-base font-extrabold text-white tracking-wide">Minari Logistics Limited</h3>
                        </div>
                    </div>
                    <p class="text-sm text-slate-300 mt-2 leading-relaxed">
                        Dry cargo, bulk cement, mobile concrete, containerized services and general transportation.
                    </p>
                    <div class="mt-4 flex items-center gap-4 text-xs text-slate-300">
                        <a href="{{ route('quote.track') }}" class="hover:text-[#FF8A00] underline">Track quote</a>
                        <a href="{{ route('admin.quotes') }}" class="hover:text-[#FF8A00] underline">Dispatch portal</a>
                    </div>
                </div>

                <!-- Col 2: Talk to dispatch -->
                <div>
                    <h4 class="text-sm font-bold text-[#FF8A00] uppercase tracking-wider">Talk to dispatch</h4>
                    <ul class="mt-3 space-y-2 text-sm text-slate-200">
                        <li>Phone: <a href="tel:+254700000000" class="hover:text-[#FF8A00]">+254 700 000 000</a></li>
                        <li>WhatsApp: <a href="https://wa.me/254700000000" target="_blank" rel="noopener noreferrer" class="hover:text-[#FF8A00]">+254 700 000 000</a></li>
                        <li>Email: <a href="mailto:info@minari.example" class="hover:text-[#FF8A00]">info@minari.example</a></li>
                    </ul>
                </div>

                <!-- Col 3: Office -->
                <div>
                    <h4 class="text-sm font-bold text-[#FF8A00] uppercase tracking-wider">Office</h4>
                    <p class="text-sm text-slate-200 mt-3">
                        Add address and map here
                    </p>
                    <p class="text-sm text-slate-300 mt-1.5">
                        Mon to Sat, 7:00 am to 6:00 pm
                    </p>
                </div>
            </div>

            <div class="mt-10 pt-6 border-t border-white/10 text-xs text-slate-400">
                Sample design for discussion. Contact details and photos are placeholders.
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
