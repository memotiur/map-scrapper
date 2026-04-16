<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $lead->business_name }} | Lead Details</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body {
            background-color: #020617;
            background-image: radial-gradient(at 0% 0%, rgba(59, 130, 246, 0.1) 0px, transparent 50%);
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .glass { background: rgba(15, 23, 42, 0.8); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.05); }
        .modal { transition: opacity 0.25s ease; z-index: 100; }
        body.modal-active { overflow: hidden; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #020617; }
        ::-webkit-scrollbar-thumb { background: #1e293b; border-radius: 10px; }
    </style>
</head>
<body class="text-slate-200 p-6 md:p-12">

<div class="max-w-5xl mx-auto">
    <div class="flex justify-between items-center mb-8">
        <a href="{{ route('leads.manage') }}" class="flex items-center gap-2 text-slate-400 hover:text-white transition-colors">
            <i data-lucide="arrow-left" class="w-5 h-5"></i> Back to Repository
        </a>
        <div class="flex gap-3">
            <button onclick="window.print()" class="p-2.5 rounded-xl glass hover:bg-slate-800 transition-all text-slate-400">
                <i data-lucide="printer" class="w-5 h-5"></i>
            </button>
        </div>
    </div>

    <div class="glass rounded-[2.5rem] p-8 md:p-12 mb-8 relative overflow-hidden border-l-4 border-l-blue-600">
        <div class="absolute top-0 right-0 p-8 flex flex-col items-end gap-1">
            <span class="px-4 py-2 rounded-full bg-blue-500/10 text-blue-400 border border-blue-500/20 text-xs font-bold uppercase tracking-widest">
                {{ $lead->status ?? 'NEW' }}
            </span>
            <span class="text-[10px] text-slate-500 font-bold">ID: #{{ $lead->id }}</span>
        </div>

        <div class="flex flex-col md:flex-row gap-8 items-start">
            <div class="w-24 h-24 rounded-3xl bg-gradient-to-br from-blue-600 to-indigo-700 flex items-center justify-center text-4xl font-black shadow-2xl shadow-blue-500/20">
                {{ substr($lead->business_name, 0, 1) }}
            </div>
            <div class="flex-1">
                <h1 class="text-4xl md:text-5xl font-extrabold text-white mb-3 tracking-tight">{{ $lead->business_name }}</h1>
                <div class="flex flex-wrap gap-4 items-center text-slate-400">
                    <span class="flex items-center gap-1.5 font-semibold text-blue-400"><i data-lucide="tag" class="w-4 h-4"></i> {{ $lead->category }}</span>
                    <span class="w-1.5 h-1.5 rounded-full bg-slate-700"></span>
                    <span class="flex items-center gap-1.5 text-amber-500 font-bold">
                        <i data-lucide="star" class="w-4 h-4 fill-current"></i> {{ $lead->rating }} ({{ $lead->review_count }} Reviews)
                    </span>
                    <span class="w-1.5 h-1.5 rounded-full bg-slate-700"></span>
                    <span class="flex items-center gap-1.5 text-slate-400 font-medium">
                        <i data-lucide="map" class="w-4 h-4"></i> {{ $lead->country ?? 'USA' }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        <div class="md:col-span-2 space-y-8">

            <div class="glass rounded-[2rem] p-8">
                <h3 class="text-xl font-bold text-white mb-6 flex items-center gap-3">
                    <i data-lucide="info" class="text-blue-500"></i> Core Contact Info
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-8">
                    <div>
                        <p class="text-xs font-bold text-slate-500 uppercase mb-2 tracking-widest">Phone Number</p>
                        <p class="text-lg font-bold text-white tracking-tight">{{ $lead->phone ?? 'N/A' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-500 uppercase mb-2 tracking-widest">Email Address</p>
                        <p class="text-lg font-bold {{ $lead->email ? 'text-emerald-400' : 'text-slate-600' }}">
                            {{ $lead->email ?? 'Searching...' }}
                        </p>
                    </div>
                    <div class="sm:col-span-2 border-t border-slate-800/50 pt-6">
                        <p class="text-xs font-bold text-slate-500 uppercase mb-2 tracking-widest">Physical Address</p>
                        <p class="text-lg text-slate-300 leading-relaxed">{{ trim(str_replace('', '', $lead->address)) }}</p>
                    </div>
                </div>
            </div>

            <div class="glass rounded-[2rem] p-8">
                <h3 class="text-xl font-bold text-white mb-6 flex items-center gap-3">
                    <i data-lucide="search" class="text-blue-500"></i> SEO Metadata Audit
                </h3>
                @if($lead->performance)
                    <div class="space-y-6">
                        <div>
                            <p class="text-[10px] font-bold text-slate-500 uppercase mb-2 tracking-widest">Live Site Title</p>
                            <p class="text-lg font-bold text-white leading-tight">
                                {{ $lead->performance->site_title ?? 'No title detected' }}
                            </p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-slate-500 uppercase mb-2 tracking-widest">Meta Description</p>
                            <p class="text-sm text-slate-400 leading-relaxed italic">
                                "{{ $lead->performance->meta_description ?? 'No meta description found. This is a critical SEO gap for ' . $lead->business_name }}"
                            </p>
                        </div>
                    </div>
                @else
                    <div class="p-6 text-center border-2 border-dashed border-slate-800 rounded-2xl text-slate-500">No SEO data available. Run audit to sync.</div>
                @endif
            </div>

            <div class="glass rounded-[2rem] p-8">
                <div class="flex justify-between items-center mb-8">
                    <h3 class="text-xl font-bold text-white flex items-center gap-3">
                        <i data-lucide="zap" class="text-yellow-400"></i> Website Performance
                    </h3>
                    @if($lead->performance)
                        <span class="text-[10px] text-slate-500 font-bold uppercase tracking-widest">
                        Last Audited: {{ $lead->performance->updated_at->diffForHumans() }}
                    </span>
                    @endif
                </div>

                @if($lead->performance)
                    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 mb-10">
                        <div class="lg:col-span-1 flex flex-col items-center justify-center p-6 rounded-[2rem] bg-slate-950/40 border border-slate-800 relative overflow-hidden group">
                            <div class="absolute inset-0 bg-blue-600/5"></div>
                            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-4 z-10">Health Score</p>
                            <div class="w-24 h-24 rounded-full border-4 border-slate-800 flex items-center justify-center z-10">
                                <span class="text-3xl font-black {{ ($lead->performance->performance_score ?? 0) >= 80 ? 'text-emerald-400' : (($lead->performance->performance_score ?? 0) >= 50 ? 'text-amber-400' : 'text-red-400') }}">
                                    {{ $lead->performance->performance_score ?? '0' }}
                                </span>
                            </div>
                        </div>

                        <div class="lg:col-span-3 grid grid-cols-2 md:grid-cols-3 gap-4">
                            <div class="p-5 rounded-2xl bg-slate-950/50 border border-slate-800">
                                <p class="text-[10px] font-bold text-slate-500 uppercase mb-2">Load Speed</p>
                                <p class="text-xl font-black text-blue-400">{{ $lead->performance->load_speed ?? 'N/A' }}</p>
                            </div>
                            <div class="p-5 rounded-2xl bg-slate-950/50 border border-slate-800">
                                <p class="text-[10px] font-bold text-slate-500 uppercase mb-2">CMS / Tech</p>
                                <p class="text-lg font-black text-white italic">{{ $lead->performance->cms_type ?? 'Custom' }}</p>
                            </div>
                            <div class="p-5 rounded-2xl bg-slate-950/50 border border-slate-800 text-center">
                                <p class="text-[10px] font-bold text-slate-500 uppercase mb-2">SSL Status</p>
                                <p class="text-lg font-black {{ strtolower($lead->performance->ssl_status) == 'active' ? 'text-emerald-400' : 'text-red-400' }}">
                                    {{ $lead->performance->ssl_status ?? 'N/A' }}
                                </p>
                            </div>
                            <div class="p-5 rounded-2xl bg-slate-950/50 border border-slate-800">
                                <p class="text-[10px] font-bold text-slate-500 uppercase mb-2">Mobile Optimization</p>
                                <p class="text-lg font-black {{ $lead->performance->is_mobile_friendly ? 'text-emerald-400' : 'text-red-400' }}">
                                    {{ $lead->performance->is_mobile_friendly ? 'READY' : 'POOR' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-6 border-t border-slate-800/50">
                        <div class="space-y-4">
                            <h4 class="text-xs font-bold text-slate-500 uppercase tracking-widest">Market Tracking</h4>
                            <div class="flex items-center justify-between p-3 border-b border-slate-800/50">
                                <span class="text-sm font-medium">Google Analytics</span>
                                <i data-lucide="{{ $lead->performance->has_google_analytics ? 'check-circle' : 'x-circle' }}" class="w-4 h-4 {{ $lead->performance->has_google_analytics ? 'text-emerald-500' : 'text-slate-600' }}"></i>
                            </div>
                            <div class="flex items-center justify-between p-3 border-b border-slate-800/50">
                                <span class="text-sm font-medium">Facebook Pixel</span>
                                <i data-lucide="{{ $lead->performance->has_fb_pixel ? 'check-circle' : 'x-circle' }}" class="w-4 h-4 {{ $lead->performance->has_fb_pixel ? 'text-blue-500' : 'text-slate-600' }}"></i>
                            </div>
                        </div>

                        <div class="p-6 rounded-[1.5rem] bg-blue-600/5 border border-blue-600/10">
                            <h4 class="text-xs font-bold text-blue-400 uppercase tracking-widest mb-4">Lead Score Insight</h4>
                            <p class="text-xs text-slate-400 leading-relaxed">
                                {{ $lead->performance->audit_note ?? 'This business has high social authority but technical gaps in website performance.' }}
                            </p>
                        </div>
                    </div>
                @else
                    <div class="p-10 text-center glass rounded-2xl border-dashed border-slate-700 text-slate-500">Audit results pending.</div>
                @endif
            </div>

            <div class="glass rounded-[2rem] p-8 border-l-4 border-l-blue-600 shadow-xl">
                <h3 class="text-xl font-bold text-white mb-2">Conversion Ready</h3>
                <p class="text-xs text-slate-400 mb-6 font-medium tracking-tight leading-relaxed">A custom proposal is ready for md.motiur@qubit.lab</p>

                <div class="space-y-3">
                    <form action="{{ route('website.report.process') }}" method="POST" id="auditTriggerForm">
                        @csrf
                        <input type="hidden" name="website" value="{{ $lead->website }}">
                        <button type="submit" class="w-full py-4 rounded-2xl bg-slate-800 hover:bg-slate-700 text-white font-bold flex items-center justify-center gap-2 border border-slate-700 transition-all shadow-lg">
                            <i data-lucide="bar-chart-3" class="w-5 h-5 text-emerald-500"></i> WEBSITE METRICS
                        </button>
                    </form>

                    <button onclick="toggleModal()" class="w-full py-4 rounded-2xl bg-blue-600 hover:bg-blue-500 text-white font-bold flex items-center justify-center gap-2 transition-all shadow-lg shadow-blue-600/20">
                        <i data-lucide="mail" class="w-5 h-5"></i> GENERATE DRAFT
                    </button>
                </div>
            </div>

            <div id="loadingOverlay" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md z-[200] flex flex-col items-center justify-center hidden">
                <div class="w-16 h-16 border-4 border-blue-500/20 border-t-blue-500 rounded-full animate-spin mb-4"></div>
                <h2 class="text-xl font-bold text-white">Deep Auditing Website...</h2>
                <p class="text-slate-500 text-sm mt-2">Checking Performance, SEO & Tracking Pixels</p>
            </div>

            <script>
                // বাটন ক্লিক করলে লোডার দেখানোর স্ক্রিপ্ট
                document.getElementById('auditTriggerForm').addEventListener('submit', function() {
                    document.getElementById('loadingOverlay').classList.remove('hidden');
                });
            </script>
        </div>

        <div class="space-y-8">
            <div class="glass rounded-[2rem] p-8 border-l-4 border-l-blue-600 shadow-xl">
                <h3 class="text-xl font-bold text-white mb-2">Conversion Ready</h3>
                <p class="text-xs text-slate-400 mb-6 font-medium tracking-tight leading-relaxed">A custom proposal is ready for md.motiur@qubit.lab</p>

                <button onclick="toggleModal()" class="w-full py-4 rounded-2xl bg-blue-600 hover:bg-blue-500 text-white font-bold flex items-center justify-center gap-2 transition-all shadow-lg shadow-blue-600/20">
                    <i data-lucide="mail" class="w-5 h-5"></i> GENERATE DRAFT
                </button>
            </div>

            <div class="glass rounded-[2rem] p-8">
                <h3 class="text-xl font-bold text-white mb-6">Digital Assets</h3>
                <div class="space-y-4">
                    @if($lead->website)
                        <a href="{{ $lead->website }}" target="_blank" class="flex items-center justify-between p-4 rounded-2xl bg-slate-900/50 border border-slate-800 hover:border-blue-500 transition-all group">
                            <span class="flex items-center gap-3 font-bold text-sm"><i data-lucide="globe" class="w-5 h-5 text-blue-500"></i> Website</span>
                            <i data-lucide="external-link" class="w-4 h-4 text-slate-600"></i>
                        </a>
                    @endif
                    <a href="{{ $lead->maps_link }}" target="_blank" class="flex items-center justify-between p-4 rounded-2xl bg-slate-900/50 border border-slate-800 hover:border-red-500 transition-all group">
                        <span class="flex items-center gap-3 font-bold text-sm"><i data-lucide="map-pin" class="w-5 h-5 text-red-500"></i> G-Maps Profile</span>
                        <i data-lucide="external-link" class="w-4 h-4 text-slate-600"></i>
                    </a>
                </div>

                <div class="mt-8 pt-8 border-t border-slate-800">
                    <p class="text-xs font-bold text-slate-500 uppercase mb-4 tracking-widest">Connected Socials</p>
                    <div class="flex flex-wrap gap-4">
                        @if($lead->facebook)
                            <a href="{{ $lead->facebook }}" target="_blank" class="w-12 h-12 rounded-xl bg-blue-600/10 flex items-center justify-center text-blue-500 hover:bg-blue-600 hover:text-white transition-all">
                                <i data-lucide="facebook" class="w-5 h-5"></i>
                            </a>
                        @endif
                        @if($lead->linkedin)
                            <a href="{{ $lead->linkedin }}" target="_blank" class="w-12 h-12 rounded-xl bg-sky-600/10 flex items-center justify-center text-sky-500 hover:bg-sky-600 hover:text-white transition-all">
                                <i data-lucide="linkedin" class="w-5 h-5"></i>
                            </a>
                        @endif
                        @if($lead->instagram)
                            <a href="{{ $lead->instagram }}" target="_blank" class="w-12 h-12 rounded-xl bg-pink-600/10 flex items-center justify-center text-pink-500 hover:bg-pink-600 hover:text-white transition-all">
                                <i data-lucide="instagram" class="w-5 h-5"></i>
                            </a>
                        @endif
                        @if(!$lead->facebook && !$lead->linkedin && !$lead->instagram)
                            <p class="text-xs text-slate-600">No social profiles found.</p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="glass rounded-[2rem] p-8">
                <h3 class="text-xl font-bold text-white mb-6 flex items-center gap-3">
                    <i data-lucide="clock" class="text-blue-500"></i> Operation Hours
                </h3>
                <div class="text-slate-400 whitespace-pre-line leading-relaxed text-xs">
                    {{ $lead->working_hours ?? 'Operation schedule not synced from G-Maps.' }}
                </div>
            </div>
        </div>
    </div>
</div>

<div id="emailModal" class="modal opacity-0 pointer-events-none fixed w-full h-full top-0 left-0 flex items-center justify-center">
    <div onclick="toggleModal()" class="modal-overlay absolute w-full h-full bg-slate-950/90 backdrop-blur-md"></div>
    <div class="modal-container glass w-full max-w-2xl mx-auto rounded-[2.5rem] shadow-2xl z-50 overflow-hidden">
        <div class="p-8 md:p-10 text-left">
            <div class="flex justify-between items-center mb-8">
                <h4 class="text-2xl font-bold text-white flex items-center gap-3"><i data-lucide="mail" class="text-blue-500"></i> Conversion Draft</h4>
                <button onclick="toggleModal()" class="text-slate-500 hover:text-white"><i data-lucide="x"></i></button>
            </div>
            <div class="bg-slate-950/50 rounded-3xl p-6 border border-slate-800 space-y-4">
                <div class="pb-4 border-b border-slate-800">
                    <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Subject</p>
                    <p class="text-white font-bold tracking-tight">Strategy for {{ $lead->business_name }}: Optimizing Your {{ $lead->rating }}-Star Reputation</p>
                </div>
                <div class="text-slate-300 text-sm leading-relaxed space-y-4 max-h-[300px] overflow-y-auto pr-2">
                    <p>Hello Team,</p>
                    <p>I was analyzing roofing contractors in Dallas and noticed **{{ $lead->business_name }}** has an impressive **{{ $lead->rating }} rating**. This shows you clearly value your customers.</p>
                    <p>However, my technical audit shows your website takes **{{ $lead->performance?->load_speed ?? 'over 2s' }}** to load. In today's market, even a 1-second delay can lose you 7% of conversions.</p>
                    <div class="p-4 bg-blue-600/5 rounded-xl border border-blue-500/10">
                        <p class="font-bold text-blue-400 mb-2">Technical Recommendations:</p>
                        <ul class="space-y-1 text-xs">
                            <li>• Improve Score (Currently {{ $lead->performance?->performance_score ?? 'Low' }})</li>
                            @if($lead->performance && !$lead->performance->has_fb_pixel) <li>• Install Facebook Pixel for Retargeting Ads</li> @endif
                            <li>• Optimize Meta Tags for Better Local SEO</li>
                        </ul>
                    </div>
                    <p>At **Qubit Solution Lab**, we help Dallas businesses turn their G-Maps reputation into a high-performance lead generation engine. Are you available for a brief call?</p>
                    <p>Regards,<br><strong>Md Motiur Rahaman</strong><br>CEO, Qubit Solution Lab</p>
                </div>
            </div>
            <div class="flex justify-end pt-8 gap-4">
                <button class="px-6 py-3 rounded-xl border border-slate-700 font-bold hover:bg-slate-800" onclick="toggleModal()">Close</button>
                <button onclick="alert('Proposal content copied!')" class="px-8 py-3 rounded-xl bg-blue-600 text-white font-bold hover:bg-blue-500 shadow-lg shadow-blue-600/20">COPY DRAFT</button>
            </div>
        </div>
    </div>
</div>

<script>
    lucide.createIcons();
    function toggleModal() {
        const body = document.querySelector('body');
        const modal = document.querySelector('#emailModal');
        modal.classList.toggle('opacity-0');
        modal.classList.toggle('pointer-events-none');
        body.classList.toggle('modal-active');
    }
</script>
</body>
</html>
