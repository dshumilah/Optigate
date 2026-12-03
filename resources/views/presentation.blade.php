@extends('layouts.app')

@section('title', 'Client Website Presentation Video | Minari Logistics Limited')

@section('content')
<section class="py-12 bg-slate-50 min-h-[82vh]">
    <div class="max-w-5xl mx-auto px-4 sm:px-6">

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
            <div>
                <div class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#0084D6] mb-1">
                    Client Walkthrough &amp; Demo
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#002068]">
                    Minari Logistics — Website Presentation Video
                </h1>
                <p class="text-sm text-slate-600 mt-1">
                    A guided 1080p HD walkthrough of the branded website, quote-request system, fleet showcase, and dispatch portal.
                </p>
            </div>

            <div class="flex items-center gap-3 shrink-0">
                <a href="{{ asset('videos/minari_website_presentation.mp4') }}"
                   download="Minari_Logistics_Website_Presentation.mp4"
                   class="inline-flex items-center gap-2 bg-[#FF8A00] hover:bg-[#e67c00] text-white font-bold text-xs px-4 py-3 rounded-lg shadow-sm transition">
                    <span>&darr; Download MP4 Video</span>
                </a>
                <a href="{{ route('home') }}"
                   class="inline-flex items-center gap-1.5 bg-white hover:bg-slate-100 text-[#002068] font-semibold text-xs px-4 py-3 rounded-lg border border-slate-300 transition">
                    <span>&larr; Back to Website</span>
                </a>
            </div>
        </div>

        <!-- Video Player Card -->
        <div class="bg-slate-900 rounded-2xl overflow-hidden shadow-xl border border-slate-800">
            <div class="h-1.5 w-full bg-gradient-to-r from-[#002068] via-[#0084D6] to-[#FF8A00]"></div>
            <div class="p-3 sm:p-4 bg-slate-950">
                <video id="presentationVideo"
                       controls
                       autoplay
                       loop
                       muted
                       playsinline
                       poster="{{ asset('images/minari_hero_banner.jpg') }}"
                       class="w-full rounded-xl border border-slate-800 shadow-lg aspect-video bg-black">
                    <source src="{{ asset('videos/minari_website_presentation.mp4') }}" type="video/mp4">
                    Your browser does not support HTML5 video.
                </video>
            </div>
            <div class="px-6 py-4 bg-[#002068] text-white flex flex-wrap items-center justify-between gap-4 text-xs">
                <div class="flex items-center gap-3">
                    <span class="px-2.5 py-1 rounded bg-[#FF8A00] text-white font-extrabold uppercase">1080p HD MP4</span>
                    <span class="text-slate-200 font-medium">Complete 7-Scene Client Walkthrough</span>
                </div>
                <div class="flex items-center gap-3">
                    <button type="button"
                            onclick="const v = document.getElementById('presentationVideo'); v.currentTime = 0; v.play();"
                            class="bg-white/10 hover:bg-white/20 text-white font-semibold px-3 py-1.5 rounded transition">
                        &#8634; Replay from Start
                    </button>
                    <button type="button"
                            onclick="const v = document.getElementById('presentationVideo'); if (v.requestFullscreen) v.requestFullscreen();"
                            class="bg-white/10 hover:bg-white/20 text-white font-semibold px-3 py-1.5 rounded transition">
                        &#x26F6; Fullscreen
                    </button>
                </div>
            </div>
        </div>

        <!-- Chapter / Scene Breakdown for Client Meeting -->
        <div class="mt-10">
            <h2 class="text-lg font-extrabold text-[#002068] mb-4">Presentation Chapters Included in This Clip</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                <button type="button" onclick="seekScene(0)" class="text-left p-4 rounded-xl bg-white border border-slate-200 hover:border-[#0084D6] transition">
                    <span class="font-extrabold text-[#FF8A00]">Scene 01 (0:00)</span>
                    <h3 class="font-bold text-[#002068] text-sm mt-1">Branded Hero &amp; Identity</h3>
                    <p class="text-slate-500 mt-1">Official Minari logo, Navy/Sky/Orange palette &amp; fleet banner.</p>
                </button>
                <button type="button" onclick="seekScene(3)" class="text-left p-4 rounded-xl bg-white border border-slate-200 hover:border-[#0084D6] transition">
                    <span class="font-extrabold text-[#FF8A00]">Scene 02 (0:03)</span>
                    <h3 class="font-bold text-[#002068] text-sm mt-1">Live Quote Form Demo</h3>
                    <p class="text-slate-500 mt-1">Step-by-step completion of the "Get a quote today" form.</p>
                </button>
                <button type="button" onclick="seekScene(9)" class="text-left p-4 rounded-xl bg-white border border-slate-200 hover:border-[#0084D6] transition">
                    <span class="font-extrabold text-[#FF8A00]">Scene 03–05 (0:09)</span>
                    <h3 class="font-bold text-[#002068] text-sm mt-1">Services, Fleet &amp; Workflow</h3>
                    <p class="text-slate-500 mt-1">5 core transport services, branded trucks &amp; 4-step delivery flow.</p>
                </button>
                <button type="button" onclick="seekScene(22)" class="text-left p-4 rounded-xl bg-white border border-slate-200 hover:border-[#0084D6] transition">
                    <span class="font-extrabold text-[#FF8A00]">Scene 06–07 (0:22)</span>
                    <h3 class="font-bold text-[#002068] text-sm mt-1">Quote Summary &amp; Admin Desk</h3>
                    <p class="text-slate-500 mt-1">Printable client quote summary &amp; staff quote management portal.</p>
                </button>
            </div>
        </div>

    </div>
</section>
@endsection

@push('scripts')
<script>
    function seekScene(seconds) {
        const video = document.getElementById('presentationVideo');
        if (video) {
            video.currentTime = seconds;
            video.play();
        }
    }
</script>
@endpush
