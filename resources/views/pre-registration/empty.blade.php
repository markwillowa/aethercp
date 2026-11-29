@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto px-4 py-16 text-center space-y-4">
    <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-10 space-y-4">
        <div class="w-14 h-14 rounded-2xl bg-cyan-500/15 border border-cyan-500/30 flex items-center justify-center mx-auto text-cyan-400">
            <i data-lucide="calendar-clock" class="w-7 h-7"></i>
        </div>
        <h1 class="text-2xl font-bold text-white">No Active Pre-Registration Campaign</h1>
        <p class="text-sm text-slate-400">There are currently no public pre-registration campaigns open. Check back soon or visit our news board for launch updates.</p>
        <div class="pt-2">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-cyan-500 text-slate-950 font-bold text-xs uppercase tracking-wider">
                <i data-lucide="home" class="w-4 h-4"></i>
                <span>Return Home</span>
            </a>
        </div>
    </div>
</div>
@endsection
