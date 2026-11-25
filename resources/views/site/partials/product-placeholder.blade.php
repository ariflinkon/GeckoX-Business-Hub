{{-- Drawn stand-in for a product screenshot until a cover image is uploaded in the admin. --}}
@php
    $name = $p->tr('name');
    $initials = collect(preg_split('/\s+/u', (string) $p->tr('name', 'en')))->filter(fn ($w) => preg_match('/^\p{L}/u', $w))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $features = collect($p->features ?? [])->take($compact ?? false ? 2 : 4);
@endphp
<div class="flex h-full w-full flex-col overflow-hidden rounded-[calc(var(--gx-radius)*.8)] border border-line bg-surface text-left {{ ($compact ?? false) ? '' : '' }}">
    <div class="flex items-center gap-1.5 border-b border-line px-4 py-2.5">
        <span class="h-2.5 w-2.5 rounded-full bg-line"></span><span class="h-2.5 w-2.5 rounded-full bg-line"></span><span class="h-2.5 w-2.5 rounded-full bg-line"></span>
        <span class="ml-3 h-2 w-24 rounded-[calc(var(--gx-radius)*.75)] bg-paper"></span>
    </div>
    <div class="flex flex-1 gap-4 p-4 {{ ($compact ?? false) ? '' : 'md:p-6' }}">
        <div class="hidden w-1/4 flex-col gap-2 sm:flex">
            <span class="grid h-10 w-10 place-items-center rounded-lg bg-{{ $p->division }} font-display text-sm font-bold text-white">{{ $initials }}</span>
            @for($i = 0; $i < 4; $i++)<span class="h-2 rounded-[calc(var(--gx-radius)*.75)] bg-paper {{ $i === 0 ? 'w-full' : 'w-3/4' }}"></span>@endfor
        </div>
        <div class="flex flex-1 flex-col gap-3">
            <div class="grid grid-cols-3 gap-2">
                @foreach([62, 38, 81] as $n)
                    <div class="rounded-lg border border-line p-2.5"><span class="block h-1.5 w-10 rounded-[calc(var(--gx-radius)*.75)] bg-paper"></span><span class="mt-2 block font-display text-lg font-semibold text-ink/70">{{ bn_digits((string) $n) }}</span></div>
                @endforeach
            </div>
            @unless($compact ?? false)
                <div class="flex h-20 items-end gap-1.5 rounded-lg border border-line p-2.5">
                    @foreach([30, 45, 35, 60, 50, 72, 64, 85, 70, 92] as $h)<span class="flex-1 rounded-sm bg-{{ $p->division }}/{{ $loop->last ? '80' : '25' }}" style="height: {{ $h }}%"></span>@endforeach
                </div>
            @endunless
            @foreach($features as $f)
                <div class="flex items-center gap-2 text-[13px] text-ink/60"><span class="h-1.5 w-1.5 shrink-0 rounded-full bg-{{ $p->division }}"></span><span class="truncate">{{ t($f['title'] ?? null) }}</span></div>
            @endforeach
        </div>
    </div>
</div>
