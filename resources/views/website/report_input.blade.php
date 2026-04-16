<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <title>LeadGen Pro | Audit Engine</title>
</head>
<body class="bg-[#020617] text-white font-['Plus_Jakarta_Sans'] flex items-center justify-center min-h-screen overflow-hidden">

<div id="main-content" class="max-w-md w-full p-8 rounded-[2.5rem] bg-slate-900/50 border border-slate-800 backdrop-blur-xl relative z-10">
    <h2 class="text-3xl font-black mb-2 tracking-tighter">Deep Scan <span class="text-blue-500 italic">Audit</span></h2>
    <p class="text-slate-400 text-sm mb-8 font-medium">Analyze performance, SEO, and visibility in 60 seconds.</p>

    <form action="{{ route('website.report.process') }}" method="POST" id="auditForm">
        @csrf
        <div class="mb-5">
            <input type="url" name="website" placeholder="https://your-client-website.com" required
                   class="w-full px-6 py-5 bg-slate-950 border border-slate-800 rounded-2xl outline-none focus:ring-2 focus:ring-blue-500 transition-all text-sm font-bold">
        </div>
        <button type="submit" class="w-full bg-blue-600 hover:bg-blue-500 py-5 rounded-2xl font-black text-xs uppercase tracking-widest shadow-xl shadow-blue-600/20 transition-all flex items-center justify-center gap-2">
            START ENGINE
        </button>
    </form>
</div>

<div id="loader" class="fixed inset-0 bg-[#020617] z-50 flex flex-col items-center justify-center hidden">
    <div class="w-24 h-24 border-4 border-blue-500/20 border-t-blue-500 rounded-full animate-spin mb-8"></div>
    <h2 class="text-2xl font-black tracking-widest animate-pulse">ANALYZING STACK...</h2>
    <p class="text-slate-500 text-xs mt-4 font-bold uppercase tracking-[0.3em]">Checking SSL, SEO & Core Vitals</p>
</div>

<script>
    document.getElementById('auditForm').addEventListener('submit', function() {
        document.getElementById('main-content').classList.add('opacity-0', 'scale-95');
        document.getElementById('loader').classList.remove('hidden');
    });
</script>
</body>
</html>
