<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lead Repository | LeadGen Pro</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>

    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['Plus Jakarta Sans', 'sans-serif'] },
                    colors: { primary: '#3b82f6', darkBg: '#020617' }
                }
            }
        }
    </script>

    <style>
        body {
            background-color: #020617;
            background-image:
                radial-gradient(at 0% 0%, rgba(59, 130, 246, 0.15) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(37, 99, 235, 0.1) 0px, transparent 50%);
            min-height: 100vh;
        }
        .glass {
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        .pagination nav { display: flex; gap: 5px; justify-content: center; }
        .pagination span, .pagination a {
            padding: 8px 16px; border-radius: 10px; background: rgba(30, 41, 59, 0.5);
            color: #94a3b8; border: 1px solid rgba(255,255,255,0.05); text-decoration: none;
        }
        .pagination .active span { background: #3b82f6; color: white; border-color: #3b82f6; }

        /* Custom styling for select to match your inputs */
        select option { background: #0f172a; color: white; }
    </style>
</head>
<body class="text-slate-200 antialiased p-6 md:p-10">

<div class="max-w-7xl mx-auto">
    <header class="flex flex-col md:flex-row justify-between items-end mb-10 gap-6">
        <div>
            <h1 class="text-3xl font-extrabold text-white flex items-center gap-3">
                <i data-lucide="database" class="text-blue-500"></i> Lead <span class="text-blue-500">Repository</span>
            </h1>
            <p class="text-slate-400 font-medium mt-1">Manage, Filter, and Enrich your B2B database.</p>
        </div>
        <div class="flex gap-3">
            <button id="bulkSyncBtn" onclick="startBulkSync()" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-sm font-bold transition-all flex items-center gap-2 shadow-lg shadow-blue-600/20">
                <i data-lucide="play" class="w-4 h-4"></i> START BULK SYNC
            </button>

            <a href="{{ route('leads.export') }}" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-bold transition-all flex items-center gap-2">
                <i data-lucide="download" class="w-4 h-4"></i> EXPORT CSV
            </a>
            <a href="{{ route('scraper.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-sm font-bold border border-slate-700 transition-all">
                + SCRAPE NEW
            </a>
        </div>
    </header>

    <section class="glass p-6 rounded-3xl mb-8">
        <form method="GET" action="{{ route('leads.manage') }}" class="grid grid-cols-1 md:grid-cols-6 gap-4">
            <div class="relative md:col-span-1">
                <i data-lucide="search" class="absolute left-3 top-2.5 w-4 h-4 text-slate-500"></i>
                <input type="text" name="name" value="{{ request('name') }}" placeholder="Business Name" class="w-full bg-slate-950/50 border border-slate-800 rounded-xl pl-10 pr-4 py-2 text-sm outline-none focus:ring-1 focus:ring-blue-500">
            </div>

            <div class="relative md:col-span-1">
                <i data-lucide="tag" class="absolute left-3 top-2.5 w-4 h-4 text-slate-500"></i>
                <select name="category" class="w-full bg-slate-950/50 border border-slate-800 rounded-xl pl-10 pr-4 py-2 text-sm outline-none focus:ring-1 focus:ring-blue-500 appearance-none">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ request('category') == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>

            <div class="relative md:col-span-1">
                <i data-lucide="layers" class="absolute left-3 top-2.5 w-4 h-4 text-slate-500"></i>
                <select name="cms_type" class="w-full bg-slate-950/50 border border-slate-800 rounded-xl pl-10 pr-4 py-2 text-sm outline-none focus:ring-1 focus:ring-blue-500 appearance-none">
                    <option value="">Any CMS</option>
                    @foreach($cms_types as $cms)
                        <option value="{{ $cms }}" {{ request('cms_type') == $cms ? 'selected' : '' }}>{{ $cms }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2 md:col-span-1">
                <input type="number" name="min_score" value="{{ request('min_score') }}" placeholder="Min Score" class="w-full bg-slate-950/50 border border-slate-800 rounded-xl px-3 py-2 text-sm outline-none focus:ring-1 focus:ring-blue-500">
                <span class="text-slate-600">-</span>
                <input type="number" name="max_score" value="{{ request('max_score') }}" placeholder="Max" class="w-full bg-slate-950/50 border border-slate-800 rounded-xl px-3 py-2 text-sm outline-none focus:ring-1 focus:ring-blue-500">
            </div>

            <button type="submit" class="bg-blue-600 hover:bg-blue-500 text-white rounded-xl font-bold py-2 text-sm transition-all shadow-lg shadow-blue-600/20">
                APPLY FILTERS
            </button>
            <a href="{{ route('leads.manage') }}" class="flex items-center justify-center text-slate-500 hover:text-white text-xs font-bold uppercase tracking-widest border border-slate-800 rounded-xl px-4">Reset</a>
        </form>
    </section>

    <div class="glass rounded-[2rem] overflow-hidden shadow-2xl border-slate-800">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                <tr class="bg-slate-950/30 text-slate-500 text-xs font-bold uppercase tracking-widest border-b border-slate-800">
                    <th class="px-8 py-5">Business Details</th>
                    <th class="px-6 py-5 text-center">Audit Status</th>
                    <th class="px-6 py-5">Performance / CMS</th>
                    <th class="px-6 py-5">Contact & Website</th>
                    <th class="px-8 py-5 text-right">Actions</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/50">
                @forelse($leads as $lead)
                    <tr class="hover:bg-slate-800/30 transition-colors group">
                        <td class="px-8 py-6">
                            <a href="{{ route('leads.view', $lead->id) }}" class="font-bold text-white hover:text-blue-400 block mb-1">
                                {{ $lead->business_name }}
                            </a>
                            <div class="flex items-center gap-2">
                                <span class="text-[10px] text-slate-500 uppercase tracking-tighter">{{ $lead->category }}</span>
                                <span class="text-slate-700">|</span>
                                <div class="flex items-center gap-1 text-amber-500 font-bold text-[10px]">
                                    <i data-lucide="star" class="w-3 h-3 fill-current"></i> {{ $lead->rating ?? '0.0' }}
                                </div>
                            </div>
                        </td>

                        <td class="px-6 py-6 text-center">
                            @if($lead->performance)
                                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/20 text-emerald-500">
                                    <div class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></div>
                                    <span class="text-[10px] font-black uppercase">Scrap Done</span>
                                </div>
                            @else
                                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-800 border border-slate-700 text-slate-500">
                                    <i data-lucide="clock" class="w-3 h-3"></i>
                                    <span class="text-[10px] font-bold uppercase">Needs Sync</span>
                                </div>
                            @endif
                        </td>

                        <td class="px-6 py-6">
                            @if($lead->performance)
                                <div class="flex items-center gap-3">
                                    <div class="text-center">
                                        <p class="text-[10px] text-slate-500 font-bold uppercase">Score</p>
                                        <p class="text-xs font-black {{ $lead->performance->performance_score >= 80 ? 'text-emerald-400' : ($lead->performance->performance_score >= 50 ? 'text-amber-400' : 'text-red-400') }}">
                                            {{ $lead->performance->performance_score ?? '0' }}%
                                        </p>
                                    </div>
                                    <div class="w-px h-6 bg-slate-800"></div>
                                    <div>
                                        <p class="text-[10px] text-slate-500 font-bold uppercase">CMS / Speed</p>
                                        <p class="text-xs font-bold text-blue-400">{{ $lead->performance->cms_type }} <span class="text-slate-600">({{ $lead->performance->load_speed }}s)</span></p>
                                    </div>
                                </div>
                            @else
                                <span class="text-[10px] text-slate-600 italic tracking-tight">No audit performed yet</span>
                            @endif
                        </td>

                        <td class="px-6 py-6">
                            <div class="text-sm text-slate-200 font-bold mb-1 italic">{{ $lead->phone ?? 'N/A' }}</div>
                            <div class="flex items-center gap-3">
                                @if($lead->website)
                                    <a href="{{ $lead->website }}" target="_blank" class="text-[10px] text-blue-400 font-bold hover:underline flex items-center gap-1">
                                        <i data-lucide="globe" class="w-3 h-3"></i> SITE
                                    </a>
                                @endif
                                @if($lead->email)
                                    <span class="text-[10px] text-emerald-400 font-bold flex items-center gap-1">
                                        <i data-lucide="mail" class="w-3 h-3"></i> EMAIL OK
                                    </span>
                                @endif
                            </div>
                        </td>

                        <td class="px-8 py-6 text-right">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('leads.view', $lead->id) }}" class="p-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 transition-all text-slate-400 hover:text-white" title="View Details">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </a>

                                <button onclick="runDeepSync({{ $lead->id }}, this)"
                                        class="p-2.5 rounded-xl border transition-all group/btn flex items-center justify-center
                                        {{ $lead->performance ? 'bg-emerald-500/10 border-emerald-500/20 text-emerald-500 hover:bg-emerald-500 hover:text-white' : 'bg-blue-600/10 border-blue-500/20 text-blue-500 hover:bg-blue-600 hover:text-white' }}"
                                        title="{{ $lead->performance ? 'Re-Sync Audit' : 'Deep Sync (Website Audit)' }}">
                                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-8 py-20 text-center text-slate-500 italic font-medium">No leads found matching your filters.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if($leads->hasPages())
            <div class="px-8 py-6 bg-slate-900/40 border-t border-slate-800 pagination">
                {{ $leads->appends(request()->query())->links() }}
            </div>
        @endif
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    lucide.createIcons();

    let isBulkSyncing = false;
    let currentController = null;

    function runDeepSync(id, btn) {
        currentController = new AbortController();

        return new Promise((resolve) => {
            const icon = btn.querySelector('svg') || btn.querySelector('i');
            btn.disabled = true;
            btn.classList.add('opacity-50', 'cursor-wait');
            if (icon) icon.classList.add('animate-spin');

            $.ajax({
                url: `/leads/deep-sync/${id}`,
                type: "POST",
                data: { _token: "{{ csrf_token() }}" },
                beforeSend: function(jqXHR) {
                    currentController.signal.addEventListener('abort', () => jqXHR.abort());
                },
                success: function(res) {
                    const row = $(btn).closest('tr');
                    // Update Status Badge
                    row.find('.inline-flex').first()
                        .removeClass('bg-slate-800 border-slate-700 text-slate-500')
                        .addClass('bg-emerald-500/10 border-emerald-500/20 text-emerald-500')
                        .html('<div class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></div><span class="text-[10px] font-black uppercase">Scrap Done</span>');

                    // Update Button Style
                    btn.classList.replace('text-blue-500', 'text-emerald-500');
                    btn.classList.replace('border-blue-500/20', 'border-emerald-500/20');
                    btn.classList.replace('bg-blue-600/10', 'bg-emerald-500/10');

                    resolve(true);
                },
                error: function(xhr, status) {
                    console.error("Audit failed for ID:", id);
                    resolve(false);
                },
                complete: function() {
                    btn.disabled = false;
                    btn.classList.remove('opacity-50', 'cursor-wait');
                    if (icon) icon.classList.remove('animate-spin');
                    currentController = null;
                }
            });
        });
    }

    async function startBulkSync() {
        if (isBulkSyncing) {
            isBulkSyncing = false;
            if (currentController) currentController.abort();
            updateSyncButton(false);
            return;
        }

        let pendingLeads = [];
        // Only target leads that haven't been synced (indicated by blue icon/style)
        $('button[onclick^="runDeepSync"]').each(function() {
            if ($(this).hasClass('text-blue-500')) {
                const idMatch = $(this).attr('onclick').match(/\d+/);
                if (idMatch) {
                    pendingLeads.push({ id: idMatch[0], element: this });
                }
            }
        });

        if (pendingLeads.length === 0) {
            alert("No pending leads found to sync!");
            return;
        }

        isBulkSyncing = true;
        updateSyncButton(true);

        for (let lead of pendingLeads) {
            if (!isBulkSyncing) break;
            await runDeepSync(lead.id, lead.element);
            if (isBulkSyncing) {
                await new Promise(resolve => setTimeout(resolve, 1500)); // Server relief delay
            }
        }

        if (isBulkSyncing) {
            isBulkSyncing = false;
            updateSyncButton(false);
            alert("Bulk sync completed!");
            location.reload();
        }
    }

    function updateSyncButton(active) {
        const btn = $('#bulkSyncBtn');
        if (active) {
            btn.removeClass('bg-blue-600 hover:bg-blue-500').addClass('bg-red-600 hover:bg-red-500');
            btn.html('<i data-lucide="square" class="w-4 h-4"></i> STOP SYNCING');
        } else {
            btn.removeClass('bg-red-600 hover:bg-red-500').addClass('bg-blue-600 hover:bg-blue-500');
            btn.html('<i data-lucide="play" class="w-4 h-4"></i> START BULK SYNC');
        }
        lucide.createIcons();
    }
</script>
</body>
</html>
