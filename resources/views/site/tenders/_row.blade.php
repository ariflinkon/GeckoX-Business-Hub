@php
    $closes = \Illuminate\Support\Carbon::parse($r['closes_at'])->setTimezone('Asia/Dhaka');
    $hours = (int) floor(now()->diffInHours($closes, false));
    $soon = $hours >= 0 && $hours < 72;
@endphp
<li class="border-b border-line">
    <a href="{{ route('tenders.show', $r['id']) }}" class="group grid gap-x-8 gap-y-2 py-5 md:grid-cols-[1fr_190px] md:items-center">
        <span class="min-w-0">
            <span class="block font-medium leading-snug text-ink group-hover:text-primary [overflow-wrap:anywhere]">{{ $r['title'] }}</span>
            <span class="mt-1.5 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted">
                <span>{{ __('tenders.nature.'.$r['nature']) }}</span>
                @if($d = $r['district_'.(is_bn() ? 'bn' : 'en')] ?? null)<span>{{ $d }}</span>@endif
                <span>ID {{ $r['external_id'] }}</span>
            </span>
        </span>
        <span class="flex items-baseline gap-3 text-sm md:block md:text-right">
            <span class="block font-semibold {{ $soon ? 'text-red-700' : 'text-ink' }}">{{ $hours < 0 ? __('tenders.closed') : ($hours < 48 ? __('tenders.hours_left', ['n' => bn_digits(max(1, $hours))]) : __('tenders.days_left', ['n' => bn_digits(intdiv($hours, 24))])) }}</span>
            <span class="block text-xs text-muted md:mt-0.5">{{ bn_digits($closes->translatedFormat('d M Y, g:i A')) }}</span>
        </span>
    </a>
</li>
