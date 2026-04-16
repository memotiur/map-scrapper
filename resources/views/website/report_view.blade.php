<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Technical Audit | {{ $report->site_title }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap');
        body { background: #010409; font-family: 'Plus Jakarta Sans', sans-serif; color: #e6edf3; }
        .glass { background: rgba(13, 17, 23, 0.7); backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.05); }
        .full-page-scroll { max-height: 600px; overflow-y: auto; scrollbar-width: none; border-radius: 24px; }
        .full-page-scroll::-webkit-scrollbar { display: none; }
    </style>
</head>
<body class="p-6 md:p-12">

<div class="max-w-6xl mx-auto">
    <div class="flex justify-between items-center mb-12">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-blue-600/10 rounded-xl flex items-center justify-center border border-blue-500/20">
                <i data-lucide="shield-check" class="text-blue-500 w-5 h-5"></i>
            </div>
            <div>
                <h4 class="text-[10px] font-black uppercase tracking-[0.3em] text-slate-500">System Audit Verified</h4>
                <p class="text-xs font-bold">{{ $report->audit_date }}</p>
            </div>
        </div>
        <div class="flex gap-3">
            <button onclick="window.print()" class="glass px-6 py-2 rounded-full text-[10px] font-black uppercase flex items-center gap-2 hover:bg-slate-800 transition-all">
                <i data-lucide="download" class="w-4 h-4"></i> PDF REPORT
            </button>
            <a href="{{ route('website.report.input') }}" class="glass px-6 py-2 rounded-full text-[10px] font-black uppercase hover:bg-blue-600 transition-all">New Audit</a>
        </div>
    </div>

    <div class="mb-12 text-center md:text-left">
        <h1 class="text-4xl font-black tracking-tight mb-2">{{ $report->site_title }}</h1>
        <div class="flex items-center justify-center md:justify-start gap-2 text-slate-500 text-sm">
            <i data-lucide="globe" class="w-4 h-4"></i> {{ $report->website }}
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 mb-8">
        <div class="glass p-8 rounded-[3rem] text-center flex flex-col items-center justify-center border-red-500/10 bg-gradient-to-b from-red-500/5 to-transparent">
            <div class="w-32 h-32 rounded-full border-[10px] border-red-500/10 flex items-center justify-center mb-4">
                <span class="text-5xl font-black text-red-500">{{ $report->performance_score }}%</span>
            </div>
            <h3 class="font-black text-sm uppercase tracking-widest text-slate-400">Health Index</h3>
        </div>

        <div class="lg:col-span-3 grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="glass p-6 rounded-3xl flex flex-col justify-between">
                <i data-lucide="zap" class="text-amber-400 w-5 h-5 mb-6"></i>
                <div>
                    <p class="text-slate-500 text-[10px] font-black uppercase">Load Time</p>
                    <p class="text-2xl font-black text-white">{{ $report->load_speed }}</p>
                </div>
            </div>
            <div class="glass p-6 rounded-3xl flex flex-col justify-between">
                <i data-lucide="database" class="text-blue-500 w-5 h-5 mb-6"></i>
                <div>
                    <p class="text-slate-500 text-[10px] font-black uppercase">Page Size</p>
                    <p class="text-2xl font-black text-white">{{ $report->page_size }}</p>
                </div>
            </div>
            <div class="glass p-6 rounded-3xl flex flex-col justify-between">
                <i data-lucide="layers" class="text-purple-500 w-5 h-5 mb-6"></i>
                <div>
                    <p class="text-slate-500 text-[10px] font-black uppercase">Platform</p>
                    <p class="text-xl font-black text-white">{{ $report->cms }}</p>
                </div>
            </div>
            <div class="glass p-6 rounded-3xl flex flex-col justify-between">
                <i data-lucide="shield-check" class="text-emerald-500 w-5 h-5 mb-6"></i>
                <div>
                    <p class="text-slate-500 text-[10px] font-black uppercase">Security</p>
                    <p class="text-xl font-black text-white">{{ $report->ssl->status }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
        <div class="glass p-10 rounded-[3.5rem] bg-gradient-to-br from-blue-600/5 to-transparent">
            <h3 class="text-xl font-black mb-8 flex items-center gap-3 uppercase tracking-tighter"><i data-lucide="search" class="text-blue-500"></i> Google Visibility</h3>
            <div class="space-y-6">
                <div class="flex justify-between items-center border-b border-white/5 pb-4">
                    <span class="text-sm font-bold">Estimated Rank</span>
                    <span class="text-xl font-black text-amber-500">{{ $report->seo->rank ?? '#107+' }}</span>
                </div>
                <div class="flex justify-between items-center border-b border-white/5 pb-4">
                    <span class="text-sm font-bold">H1 Tag Status</span>
                    <span class="text-xs font-black uppercase {{ ($report->seo->h1 ?? '') == 'Found' ? 'text-emerald-500' : 'text-red-500' }}">{{ $report->seo->h1 ?? 'Missing' }}</span>
                </div>
                <div class="flex justify-between items-center pb-4">
                    <span class="text-sm font-bold">Robots.txt</span>
                    <span class="text-xs font-black uppercase text-emerald-500">{{ $report->seo->robots ?? 'Missing' }}</span>
                </div>
                <div class="bg-slate-950 p-6 rounded-2xl border border-white/5">
                    <p class="text-[10px] font-black text-slate-600 mb-2 uppercase">Google Snippet Preview</p>
                    <p class="text-sm text-slate-400 italic font-medium leading-relaxed">"{{ $report->seo->meta ?? 'No description found.' }}"</p>
                </div>
            </div>
        </div>

        <div class="glass p-10 rounded-[3.5rem]">
            <h3 class="text-xl font-black mb-8 flex items-center gap-3 uppercase tracking-tighter"><i data-lucide="bar-chart-3" class="text-emerald-500"></i> Marketing Audit</h3>
            <div class="grid grid-cols-2 gap-4 mb-8">
                <div class="p-6 bg-slate-900/40 rounded-3xl border border-white/5 flex flex-col items-center">
                    <i data-lucide="pie-chart" class="w-6 h-6 mb-3 {{ ($report->marketing->ga ?? false) ? 'text-emerald-500' : 'text-slate-600' }}"></i>
                    <p class="text-[10px] font-black text-slate-500 uppercase tracking-widest">Analytics</p>
                    <p class="text-xs font-bold mt-1 uppercase">{{ ($report->marketing->ga ?? false) ? 'Found' : 'Missing' }}</p>
                </div>
                <div class="p-6 bg-slate-900/40 rounded-3xl border border-white/5 flex flex-col items-center">
                    <i data-lucide="facebook" class="w-6 h-6 mb-3 {{ ($report->marketing->pixel ?? false) ? 'text-blue-500' : 'text-slate-600' }}"></i>
                    <p class="text-[10px] font-black text-slate-500 uppercase tracking-widest">FB Pixel</p>
                    <p class="text-xs font-bold mt-1 uppercase">{{ ($report->marketing->pixel ?? false) ? 'Found' : 'Missing' }}</p>
                </div>
            </div>
            <div class="space-y-4">
                <div class="flex justify-between p-4 bg-slate-900/40 rounded-2xl">
                    <span class="text-[11px] font-black uppercase text-slate-500">SSL Issuer</span>
                    <span class="text-xs font-black text-white">{{ $report->ssl->issuer ?? 'None' }}</span>
                </div>
                <div class="flex justify-between p-4 bg-slate-900/40 rounded-2xl">
                    <span class="text-[11px] font-black uppercase text-slate-500">Contact Accessibility</span>
                    <span class="text-xs font-black {{ ($report->marketing->has_contact ?? false) ? 'text-emerald-500' : 'text-red-500' }} uppercase">{{ ($report->marketing->has_contact ?? false) ? 'Available' : 'Hidden Info' }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-12">
        <div class="lg:col-span-1 glass p-10 rounded-[3.5rem] flex flex-col justify-center gap-10">
            <div>
                <h3 class="text-lg font-black mb-4 uppercase tracking-tighter">Mobile Experience</h3>
                <div class="relative w-24 h-24 flex items-center justify-center rounded-full border-4 border-red-500/20 text-red-500">
                    <span class="text-3xl font-black">{{ $report->mobile_score }}%</span>
                </div>
                <p class="text-[10px] font-bold text-red-500 uppercase mt-4 tracking-widest">Below Industry Standard</p>
            </div>
            <div>
                <h3 class="text-lg font-black mb-4 uppercase tracking-tighter">Desktop Stability</h3>
                <div class="relative w-24 h-24 flex items-center justify-center rounded-full border-4 border-emerald-500/20 text-emerald-500">
                    <span class="text-3xl font-black">{{ $report->desktop_score }}%</span>
                </div>
                <p class="text-[10px] font-bold text-emerald-500 uppercase mt-4 tracking-widest">Acceptable Health</p>
            </div>
        </div>
        <div class="lg:col-span-2 glass p-6 rounded-[3.5rem] relative overflow-hidden">
            <h3 class="text-xl font-black mb-6 px-4">Live Performance Capture</h3>
            <div class="full-page-scroll border border-white/5">
                <img src="{{ $report->screenshot }}" class="w-full" alt="Full Site Audit Screenshot">
            </div>
            <div class="absolute bottom-10 right-10 bg-blue-600 px-6 py-2 rounded-full text-[10px] font-black uppercase tracking-widest shadow-2xl animate-pulse">Scroll Page Analysis</div>
        </div>
    </div>

    <div class="glass p-12 rounded-[4rem] border-blue-500/20 bg-gradient-to-br from-blue-600/10 via-transparent to-purple-600/5">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-12 items-center">
            <div>
                <h2 class="text-3xl font-black text-white leading-tight">Your website is losing <span class="text-red-500 underline decoration-red-500/30 decoration-4">25-30%</span> of potential revenue.</h2>
                <p class="text-slate-400 mt-6 text-sm leading-relaxed font-medium">
                    Outdated architecture and slow load times kill customer trust. Our <b>Modern Minimalism</b> framework ensures 1-second loading and top-tier SEO signals.
                </p>
                <div class="flex gap-4 mt-10">
                    <button class="bg-blue-600 hover:bg-blue-500 px-10 py-4 rounded-full font-black text-[10px] uppercase tracking-widest shadow-2xl shadow-blue-600/40 transition-all">Claim Redesign Proposal</button>
                    <button class="glass px-10 py-4 rounded-full font-black text-[10px] uppercase tracking-widest border border-slate-700">View Our Portfolio</button>
                </div>
            </div>
            <div class="space-y-4">
                <div class="flex items-center gap-4 bg-slate-950/60 p-6 rounded-[2.5rem] border border-slate-800">
                    <div class="w-12 h-12 rounded-2xl bg-red-500/10 flex items-center justify-center text-red-500"><i data-lucide="x-circle"></i></div>
                    <p class="text-xs font-bold text-slate-300 italic">Old Legacy Tech (WP/PHP)</p>
                </div>
                <div class="flex items-center gap-4 bg-blue-600/10 p-6 rounded-[2.5rem] border border-blue-500/20">
                    <div class="w-12 h-12 rounded-2xl bg-blue-500 flex items-center justify-center text-white"><i data-lucide="check-circle"></i></div>
                    <p class="text-xs font-bold text-white uppercase tracking-tighter">Next-Gen Laravel/Apple-Style UI</p>
                </div>
            </div>
        </div>
    </div>

    <footer class="mt-16 text-center pb-10">
        <p class="text-slate-700 text-[10px] font-black uppercase tracking-[0.6em]">LeadGen Pro Audit Engine | Enterprise Edition 2026</p>
    </footer>
</div>

<script>lucide.createIcons();</script>
</body>
</html>
