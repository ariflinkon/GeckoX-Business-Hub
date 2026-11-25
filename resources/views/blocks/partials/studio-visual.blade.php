{{-- Illustrative campaign board (decorative, not real client data) --}}
<div class="relative rounded-[var(--gx-radius)] border border-white/10 bg-white/[.04] p-5" aria-hidden="true">
    <div class="flex items-center justify-between text-xs text-paper/50">
        <span class="font-mono">campaign_board.sample</span>
        <span class="flex gap-1.5"><i class="h-2 w-2 rounded-full bg-white/20"></i><i class="h-2 w-2 rounded-full bg-white/20"></i><i class="h-2 w-2 rounded-full bg-studio"></i></span>
    </div>
    <div class="mt-5 grid grid-cols-3 gap-3">
        @foreach([['Meta', '72%'], ['Google', '48%'], ['TikTok', '35%']] as [$n, $w])
            <div class="rounded-[var(--gx-radius)] border border-white/10 p-3">
                <p class="text-[11px] text-paper/50">{{ $n }}</p>
                <div class="mt-3 h-1.5 rounded-full bg-white/10"><div class="h-full rounded-full bg-studio" style="width: {{ $w }}"></div></div>
            </div>
        @endforeach
    </div>
    <svg viewBox="0 0 320 120" class="mt-5 w-full">
        <defs><linearGradient id="sv" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="var(--gx-studio)" stop-opacity=".35"/><stop offset="1" stop-color="var(--gx-studio)" stop-opacity="0"/></linearGradient></defs>
        @for($i = 0; $i < 4; $i++)<line x1="0" x2="320" y1="{{ 20 + $i * 30 }}" y2="{{ 20 + $i * 30 }}" stroke="white" stroke-opacity=".07"/>@endfor
        <path d="M0 100 C40 95 60 80 90 82 S140 60 170 58 S220 40 250 30 S300 18 320 12 L320 120 L0 120Z" fill="url(#sv)"/>
        <path d="M0 100 C40 95 60 80 90 82 S140 60 170 58 S220 40 250 30 S300 18 320 12" fill="none" stroke="var(--gx-studio)" stroke-width="2.5"/>
        <path d="M0 108 C50 104 90 100 130 96 S220 88 320 80" fill="none" stroke="white" stroke-opacity=".3" stroke-width="1.5" stroke-dasharray="4 4"/>
    </svg>
    <div class="mt-4 grid grid-cols-3 divide-x divide-white/10 rounded-[var(--gx-radius)] border border-white/10 text-center">
        @foreach(['Spend', 'Leads', 'CPA'] as $k)
            <div class="py-3"><p class="text-[11px] text-paper/45">{{ $k }}</p><div class="mx-auto mt-2 h-2.5 w-12 rounded bg-white/15"></div></div>
        @endforeach
    </div>
</div>
