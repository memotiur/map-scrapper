<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LeadGen Pro | Precise Data Extraction</title>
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
        body { background-color: #020617; background-image: radial-gradient(at 0% 0%, rgba(59, 130, 246, 0.15) 0px, transparent 50%), radial-gradient(at 100% 100%, rgba(37, 99, 235, 0.1) 0px, transparent 50%); min-height: 100vh; }
        .glass { background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.05); }
        .progress-fill { transition: width 0.5s cubic-bezier(0.4, 0, 0.2, 1); }
    </style>
</head>
<body class="text-slate-200 antialiased">

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <header class="flex flex-col md:flex-row justify-between items-center mb-12 gap-6">
        <div>
            <div class="flex items-center gap-3 mb-2">
                <div class="p-2 bg-blue-600 rounded-xl shadow-lg shadow-blue-500/20"><i data-lucide="zap" class="w-6 h-6 text-white fill-current"></i></div>
                <h1 class="text-3xl font-extrabold tracking-tight text-white">LeadGen <span class="text-blue-500">Pro</span></h1>
            </div>
            <p class="text-slate-400 font-medium">Precision B2B Extraction Engine</p>
        </div>
        <a href="{{ route('leads.manage') }}" class="flex items-center gap-2 px-6 py-2.5 rounded-full glass bg-slate-800/50 border-slate-700 text-sm font-bold hover:bg-slate-700 transition-all text-white no-underline">
            <i data-lucide="database" class="w-4 h-4 text-blue-400"></i> MANAGE REPOSITORY
        </a>
    </header>

    <section class="glass p-1 rounded-3xl mb-12 shadow-2xl">
        <div class="p-8 rounded-[22px] bg-slate-900/40">
            <div class="flex flex-col lg:flex-row gap-4">
                <div class="relative flex-grow">
                    <div class="absolute inset-y-0 left-0 pl-5 flex items-center pointer-events-none"><i data-lucide="search" class="w-5 h-5 text-slate-500"></i></div>
                    <input type="text" id="query" class="block w-full pl-14 pr-4 py-5 bg-slate-950/50 border border-slate-800 rounded-2xl focus:ring-2 focus:ring-blue-500 outline-none text-white text-lg font-medium" placeholder="Law firms in Dubai">
                </div>
                <div class="relative w-full lg:w-40">
                    <div class="absolute inset-y-0 left-0 pl-5 flex items-center pointer-events-none"><i data-lucide="list-ordered" class="w-5 h-5 text-slate-500"></i></div>
                    <input type="number" id="limit" class="block w-full pl-14 pr-4 py-5 bg-slate-950/50 border border-slate-800 rounded-2xl focus:ring-2 focus:ring-blue-500 outline-none text-white text-lg font-medium" value="50">
                </div>
                <button id="startBtn" class="flex items-center justify-center gap-3 px-10 py-5 bg-blue-600 hover:bg-blue-500 text-white font-bold rounded-2xl transition-all shadow-lg active:scale-95">
                    <span>EXECUTE</span><i data-lucide="send" class="w-5 h-5"></i>
                </button>
                <button id="stopBtn" class="hidden flex items-center justify-center gap-3 px-10 py-5 bg-red-600 hover:bg-red-500 text-white font-bold rounded-2xl transition-all shadow-lg active:scale-95">
                    <span>STOP Engine</span><i data-lucide="square" class="w-5 h-5"></i>
                </button>
            </div>

            <div id="loader" class="hidden mt-8 p-6 rounded-2xl bg-blue-500/5 border border-blue-500/10">
                <div class="flex flex-col md:flex-row items-center justify-between gap-6 mb-4">
                    <div class="flex items-center gap-4">
                        <div class="relative inline-flex rounded-full h-4 w-4 bg-blue-500 animate-pulse"></div>
                        <div>
                            <span class="text-[10px] font-bold text-blue-400 block mb-1">CRAWLING DATA...</span>
                            <span class="text-sm font-bold text-white italic" id="statusLabel">Initializing engine...</span>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-3xl font-black text-white"><span id="sessionCount">0</span><span class="text-blue-500 text-xl"> / </span><span id="targetLimitDisplay" class="text-slate-500 text-xl">0</span></p>
                    </div>
                </div>
                <div class="w-full bg-slate-800 rounded-full h-2 overflow-hidden">
                    <div id="progressBar" class="progress-fill bg-blue-500 h-full w-0"></div>
                </div>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="glass p-6 rounded-3xl border-slate-800 flex items-center gap-5">
            <div class="p-4 bg-emerald-500/10 rounded-2xl text-emerald-500"><i data-lucide="activity" class="w-6 h-6"></i></div>
            <div><p class="text-xs text-slate-500 font-bold uppercase mb-1">Status</p><p class="text-lg font-bold text-emerald-400" id="statusText">System Ready</p></div>
        </div>
        <div class="glass p-6 rounded-3xl border-slate-800 flex items-center gap-5">
            <div class="p-4 bg-blue-500/10 rounded-2xl text-blue-500"><i data-lucide="target" class="w-6 h-6"></i></div>
            <div><p class="text-xs text-slate-500 font-bold uppercase mb-1">Target</p><p class="text-lg font-bold text-white" id="limitText">Not Set</p></div>
        </div>
        <div class="glass p-6 rounded-3xl border-slate-800 flex items-center gap-5">
            <div class="p-4 bg-purple-500/10 rounded-2xl text-purple-500"><i data-lucide="shield-check" class="w-6 h-6"></i></div>
            <div><p class="text-xs text-slate-500 font-bold uppercase mb-1">Security</p><p class="text-lg font-bold text-white">Qubit Secure</p></div>
        </div>
        <div class="glass p-6 rounded-3xl border-slate-800 flex items-center gap-5">
            <div class="p-4 bg-amber-500/10 rounded-2xl text-amber-500"><i data-lucide="zap" class="w-6 h-6"></i></div>
            <div><p class="text-xs text-slate-500 font-bold uppercase mb-1">Mode</p><p class="text-lg font-bold text-white">High Speed</p></div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    lucide.createIcons();
    let isRunning = false;
    let totalSaved = 0;
    let maxLimit = 0;
    let processedLinks = [];
    let currentAjax = null;

    $('#startBtn').click(function() {
        const q = $('#query').val();
        const limitVal = parseInt($('#limit').val()) || 0;
        if(!q || limitVal < 1) return alert("Enter query and limit.");

        isRunning = true;
        totalSaved = 0;
        maxLimit = limitVal;
        processedLinks = [];

        $('#startBtn').addClass('hidden');
        $('#stopBtn').removeClass('hidden');
        $('#loader').removeClass('hidden');
        $('#statusText').text('Extraction Active').addClass('animate-pulse text-blue-400');
        $('#limitText').text(maxLimit + " Leads");
        $('#targetLimitDisplay').text(maxLimit);
        $('#sessionCount').text(0);
        $('#progressBar').css('width', '0%');

        runExtraction(q);
    });

    function runExtraction(query) {
        if (!isRunning || totalSaved >= maxLimit) {
            if(totalSaved >= maxLimit) finishScraping("Target limit reached.");
            return;
        }

        currentAjax = $.ajax({
            url: "{{ route('scrape.start') }}",
            type: "POST",
            data: { _token: "{{ csrf_token() }}", q: query, processed: processedLinks },
            success: function(res) {
                if (!isRunning) return;

                if (res.status === 'success') {
                    totalSaved += parseInt(res.count);
                    processedLinks = res.processed;

                    // UI Update
                    $('#sessionCount').text(totalSaved);
                    let progress = (totalSaved / maxLimit) * 100;
                    $('#progressBar').css('width', progress + '%');

                    if (res.results && res.results.length > 0) {
                        $('#statusLabel').text("Saved Batch: " + res.results[res.results.length - 1].name);
                    }

                    runExtraction(query);
                } else if (res.status === 'done') {
                    finishScraping("No more results available on Maps.");
                } else {
                    $('#statusLabel').text("No new data in this scroll, retrying...");
                    setTimeout(() => runExtraction(query), 1500);
                }
            },
            error: function() {
                if (isRunning) setTimeout(() => runExtraction(query), 3000);
            }
        });
    }

    function finishScraping(msg) {
        isRunning = false;
        $('#statusLabel').text(msg);
        $('#statusText').text('Task Completed').removeClass('animate-pulse text-blue-400').addClass('text-emerald-400');
        $('#stopBtn').addClass('hidden');
        $('#startBtn').removeClass('hidden');
    }

    $('#stopBtn').click(function() {
        if(confirm("Stop engine?")) {
            isRunning = false;
            if(currentAjax) currentAjax.abort();
            window.location.reload();
        }
    });
</script>
</body>
</html>
