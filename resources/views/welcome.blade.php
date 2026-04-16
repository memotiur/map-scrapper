<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enterprise Audit | {{ $results['meta_tags']['title'] }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap');
        body { background: #010409; font-family: 'Plus Jakarta Sans', sans-serif; color: #e6edf3; scroll-behavior: smooth; }
        .glass { background: rgba(13, 17, 23, 0.7); backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.05); }
        .contact-scroll { max-height: 180px; overflow-y: auto; scrollbar-width: none; }
        .full-page-scroll { max-height: 600px; overflow-y: auto; scrollbar-width: none; border-radius: 24px; border: 1px solid rgba(255,255,255,0.05); }
        .full-page-scroll::-webkit-scrollbar { display: none; }
        .copy-toast { position: fixed; bottom: 30px; left: 50%; transform: translateX(-50%); background: #3b82f6; color: white; padding: 12px 24px; border-radius: 50px; font-size: 11px; font-weight: 800; display: none; z-index: 1000; box-shadow: 0 10px 30px rgba(59, 130, 246, 0.4); }
    </style>
</head>
<body class="p-4 md:p-12">

<div id="toast" class="copy-toast uppercase tracking-widest">Email Copied!</div>

<div class="max-w-6xl mx-auto">
    <div class="flex justify-between items-center mb-10">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-blue-600/10 rounded-xl flex items-center justify-center border border-blue-500/20">
                <i data-lucide="shield-check" class="text-blue-500 w-5 h-5"></i>
            </div>
            <p class="text-[10px] font-black uppercase tracking-[0.2em] text-slate-500 italic">Audit: {{ $results['timestamp'] }}</p>
        </div>
        <button onclick="toggleSearch()" class="bg-blue-600 px-8 py-3 rounded-full text-[10px] font-black uppercase flex items-center gap-2 hover:bg-blue-500 shadow-xl shadow-blue-600/20">
            <i data-lucide="plus" class="w-4 h-4"></i> New Audit
        </button>
    </div>

    <div id="search-container" class="hidden mb-12 animate-in fade-in duration-300">
        <div class="glass p-6 rounded-[2.5rem]">
            <form action="{{ route('website.analyze') }}" method="POST" class="flex flex-col md:flex-row gap-4">
                @csrf
                <input type="url" name="url" required placeholder="https://site.com" class="flex-1 bg-black/40 border border-white/10 p-4 rounded-2xl focus:outline-none focus:border-blue-500 text-white font-bold">
                <button type="submit" class="bg-white text-black px-10 py-4 rounded-2xl font-black text-xs uppercase tracking-widest">Analyze Now</button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-12">
        <div class="lg:col-span-2">
            <h1 class="text-4xl md:text-6xl font-black tracking-tighter leading-none mb-4">{{ $results['meta_tags']['title'] }}</h1>
            <p class="text-slate-500 font-medium flex items-center gap-2 italic"><i data-lucide="globe" class="w-4 h-4 text-blue-500"></i> {{ $results['url'] }}</p>
        </div>
        <div class="glass p-8 rounded-[3rem] border-blue-600/20 flex items-center justify-between">
            <div class="text-left">
                <p class="text-[10px] font-black uppercase text-slate-500 tracking-widest">Global Health</p>
                <p class="text-4xl font-black text-white">{{ str_replace('/100', '', $results['overall_score']) }}%</p>
            </div>
            <div class="w-16 h-16 rounded-full bg-blue-600 flex items-center justify-center text-white"><i data-lucide="activity" class="w-8 h-8"></i></div>
        </div>
    </div>

    @if($results['eligible_for_improvement'])
        <div class="glass p-8 rounded-[3rem] border-red-500/20 mb-8 bg-gradient-to-r from-red-500/5 to-transparent">
            <h3 class="text-xs font-black text-red-500 uppercase tracking-[0.3em] mb-4">Why this client is eligible:</h3>
            <div class="flex flex-wrap gap-3">
                @foreach($results['improvement_reasons'] as $reason)
                    <div class="flex items-center gap-2 bg-red-500/10 px-4 py-2 rounded-full text-[10px] font-black text-red-400 uppercase">
                        <i data-lucide="alert-circle" class="w-3 h-3"></i> {{ $reason }}
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 mb-8">
        <div class="glass p-8 rounded-[2.5rem]">
            <h4 class="text-[9px] font-black uppercase tracking-widest text-slate-500 mb-6 flex items-center gap-2"><i data-lucide="mail" class="text-blue-500 w-4 h-4"></i> Emails (Tap)</h4>
            <div class="contact-scroll space-y-2">
                @forelse($results['emails'] as $email)
                    <div onclick="copyText('{{ $email }}')" class="bg-black/40 p-3 rounded-xl border border-white/5 text-[11px] font-bold text-slate-300 truncate cursor-pointer hover:bg-blue-600/20 transition-all group flex justify-between items-center">
                        <span>{{ $email }}</span>
                        <i data-lucide="copy" class="w-3 h-3 opacity-0 group-hover:opacity-100"></i>
                    </div>
                @empty <p class="text-xs italic text-slate-600">None detected</p> @endforelse
            </div>
        </div>
        <div class="glass p-8 rounded-[2.5rem]">
            <h4 class="text-[9px] font-black uppercase tracking-widest text-slate-500 mb-6 flex items-center gap-2"><i data-lucide="phone" class="text-emerald-500 w-4 h-4"></i> Contact</h4>
            <div class="contact-scroll space-y-2">
                @forelse($results['phones'] as $phone)
                    <div class="bg-black/40 p-3 rounded-xl border border-white/5 text-[11px] font-bold text-slate-300">{{ $phone }}</div>
                @empty <p class="text-xs italic text-slate-600">None detected</p> @endforelse
            </div>
        </div>
        <div class="glass p-8 rounded-[2.5rem]">
            <h4 class="text-[9px] font-black uppercase tracking-widest text-slate-500 mb-6 flex items-center gap-2"><i data-lucide="map-pin" class="text-amber-500 w-4 h-4"></i> Address</h4>
            <p class="text-[11px] font-bold leading-relaxed text-slate-400">{{ $results['address'] }}</p>
        </div>
        <div class="glass p-8 rounded-[2.5rem]">
            <h4 class="text-[9px] font-black uppercase tracking-widest text-slate-500 mb-6 flex items-center gap-2"><i data-lucide="share-2" class="text-purple-500 w-4 h-4"></i> Social Presence</h4>
            <div class="grid grid-cols-3 gap-2">
                @foreach(['facebook', 'twitter', 'linkedin', 'instagram', 'youtube', 'x'] as $s)
                    <div class="w-full aspect-square glass rounded-xl flex items-center justify-center {{ isset($results['social_links'][$s]) ? 'text-emerald-500 border-emerald-500/20' : 'text-slate-800' }}">
                        <i data-lucide="{{ $s == 'x' ? 'twitter' : $s }}" class="w-5 h-5"></i>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
        <div class="lg:col-span-2 glass p-10 rounded-[3.5rem]">
            <h3 class="text-xl font-black mb-8 flex items-center gap-3 tracking-tighter uppercase italic"><i data-lucide="list-checks" class="text-blue-500"></i> Essential SEO Checklist</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-y-4 gap-x-10">
                @php
                    $checks = [
                        ['Meta Title Found', $results['meta_tags']['title'] !== 'N/A'],
                        ['Description Tag', $results['meta_tags']['description'] !== 'N/A'],
                        ['Keywords Detected', $results['meta_tags']['keywords'] !== 'N/A'],
                        ['OpenGraph Ready', $results['meta_tags']['og_title'] !== 'N/A'],
                        ['Google Analytics', $results['analytics']['google_analytics']],
                        ['Meta Pixel Tracker', $results['analytics']['facebook_pixel']],
                        ['SSL Protection', str_contains($results['ssl_precise'], 'Valid')],
                        ['Mobile Responsive', $results['mobile_responsive'] == 'Yes'],
                    ];
                @endphp
                @foreach($checks as $c)
                    <div class="flex justify-between border-b border-white/5 pb-2">
                        <span class="text-[11px] font-black text-slate-500 uppercase tracking-tighter">{{ $c[0] }}</span>
                        <i data-lucide="{{ $c[1] ? 'check-circle-2' : 'x-circle' }}" class="w-4 h-4 {{ $c[1] ? 'text-emerald-500' : 'text-red-500' }}"></i>
                    </div>
                @endforeach
            </div>
            <div class="mt-8 bg-black/40 p-5 rounded-2xl border border-white/5 text-sm text-slate-400 italic">
                <span class="text-[10px] font-black uppercase text-blue-500 block mb-2">Search Snippet Preview:</span>
                "{{ Str::limit($results['meta_tags']['description'], 200) }}"
            </div>
        </div>
        <div class="glass p-10 rounded-[3.5rem] flex flex-col justify-between border-blue-600/10">
            <div class="space-y-6">
                <div><p class="text-3xl font-black text-white leading-none">{{ $results['loading_time_seconds'] }}s</p><p class="text-[9px] font-black uppercase text-amber-500 tracking-widest mt-1">Load Time</p></div>
                <div><p class="text-3xl font-black text-white leading-none">{{ round($results['page_size_kb'], 1) }}KB</p><p class="text-[9px] font-black uppercase text-blue-500 tracking-widest mt-1">Asset Weight</p></div>
                <div><p class="text-xl font-black text-white uppercase">{{ $results['cms'] }}</p><p class="text-[9px] font-black uppercase text-slate-500 tracking-widest mt-1">Current Tech</p></div>
            </div>
        </div>
    </div>

    <div class="glass p-8 rounded-[4rem] mb-12">
        <div class="flex justify-between items-center mb-6 px-4">
            <h3 class="text-xl font-black italic uppercase tracking-tighter">Mobile View Rendering</h3>
            @if($results['meta_tags']['favicon'] !== 'N/A')
                <img src="{{ $results['meta_tags']['favicon'] }}" class="w-8 h-8 rounded-lg border border-white/5" alt="Favicon">
            @endif
        </div>
        <div class="full-page-scroll">
            <img src="{{ $results['screenshot_url'] }}" class="w-full" alt="Site Screenshot">
        </div>
    </div>

    <details class="glass p-8 rounded-[2rem] mb-12 border-white/5 group">
        <summary class="text-xs font-black uppercase text-slate-500 cursor-pointer flex justify-between items-center">
            <span>View Full Scrapped Context (AI Ready)</span>
            <i data-lucide="chevron-down" class="group-open:rotate-180 transition-all"></i>
        </summary>
        <div class="mt-6 text-[10px] text-slate-400 font-mono whitespace-pre-wrap leading-relaxed max-h-80 overflow-y-auto p-4 bg-black/40 rounded-xl">
            {{ $results['full_page_text'] }}
        </div>
    </details>

    <div class="glass p-12 rounded-[4rem] bg-gradient-to-br from-blue-600/10 via-transparent to-purple-600/5 text-center">
        @if($results['eligible_for_improvement'])
            <span class="bg-red-500 text-white text-[9px] font-black px-6 py-1.5 rounded-full uppercase tracking-[0.3em] mb-4 inline-block">High Priority Client</span>
        @endif
        <h2 class="text-4xl font-black text-white mb-4 tracking-tighter italic leading-tight">Architecture Shift Required.</h2>
        <p class="text-slate-400 max-w-2xl mx-auto text-sm font-medium mb-10 leading-relaxed italic">
            This site takes <span class="text-white font-bold">{{ $results['loading_time_seconds'] }}s</span> to load. We specialize in transforming legacy codebases into minimalist, sub-1s high-converting platforms.
        </p>
        <button class="bg-blue-600 px-12 py-5 rounded-full font-black text-[11px] uppercase tracking-[0.2em] shadow-2xl shadow-blue-600/40 hover:scale-105 transition-all">Request Proposal</button>
    </div>

    <footer class="text-center pb-12">
        <p class="text-slate-900 text-[9px] font-black uppercase tracking-[1em]">Audit Engine Pro 2.6 | Enterprise Performance Analysis</p>
    </footer>
</div>

<script>
    function toggleSearch() { document.getElementById('search-container').classList.toggle('hidden'); }
    function copyText(t) {
        navigator.clipboard.writeText(t).then(() => {
            const toast = document.getElementById('toast');
            toast.style.display = 'block';
            setTimeout(() => toast.style.display = 'none', 2000);
        });
    }
    lucide.createIcons();
</script>
</body>
</html>
