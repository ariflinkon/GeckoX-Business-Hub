{{-- A built-in picture for a hero slide when no photo is uploaded: a small, real-looking piece of the work,
     drawn in the brand colours. $kind: studio-1, studio-2, technology-1, technology-2. Figures are examples. --}}
@php($n = fn ($v) => bn_digits($v))
@switch($kind)
    @case('studio-1')
        {{-- Ad results: a week of orders, on deep green. The figures sit on top, so a picture overlapping the lower corner hides only the chart. --}}
        <div class="band-pine flex h-full flex-col p-5">
            <div class="flex items-center justify-between text-xs">
                <span class="font-semibold">{{ __('site.ui.report') }}</span>
                <span class="rounded-full bg-white/10 px-2 py-0.5">Meta</span>
            </div>
            <div class="mt-3 flex items-end gap-3">
                <span><span class="block text-[11px] opacity-70">{{ __('site.ui.orders') }}</span><span class="font-display text-2xl font-semibold leading-none">{{ $n('1,284') }}</span></span>
                <span class="pb-0.5 text-xs font-semibold text-[var(--gx-accent-fixed)]">+{{ $n('18') }}%</span>
            </div>
            <svg viewBox="0 0 240 80" preserveAspectRatio="none" class="mt-auto h-[55%] w-full" fill="none"><path d="M2 66 C30 60 44 44 70 50 S112 62 136 40 S190 22 238 8" stroke="var(--gx-accent-fixed)" stroke-width="2.5" stroke-linecap="round" vector-effect="non-scaling-stroke"/><path d="M2 66 C30 60 44 44 70 50 S112 62 136 40 S190 22 238 8 V80 H2Z" fill="var(--gx-accent-fixed)" fill-opacity=".12"/></svg>
        </div>
        @break
    @case('studio-2')
        {{-- An order that came from an ad, on the accent colour --}}
        <div class="keep-light flex h-full flex-col justify-center gap-3 bg-[var(--gx-accent-fixed)] p-5 text-[var(--gx-dark)]">
            <div class="rounded-lg bg-white p-3.5 shadow-[0_12px_24px_-16px_rgba(0,0,0,.35)]">
                <div class="flex items-center gap-2.5">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-[var(--gx-dark)] text-white"><x-site.icon name="shopping-bag" class="h-4 w-4" /></span>
                    <span class="min-w-0 text-xs"><span class="block font-semibold">{{ __('site.ui.new_order') }} #{{ $n('1042') }}</span><span class="block opacity-65">{{ __('site.ui.paid_bkash') }} · ৳{{ $n('2,450') }}</span></span>
                </div>
            </div>
            <p class="flex items-center gap-1.5 text-xs font-semibold"><x-site.icon name="check-circle" class="h-4 w-4" />{{ __('site.ui.sms_sent') }}</p>
        </div>
        @break
    @case('technology-1')
        {{-- Business software: stock that needs attention --}}
        <div class="keep-light flex h-full flex-col bg-white p-5 text-[#0B0D0C]">
            <div class="flex items-center justify-between text-xs"><span class="font-semibold">{{ __('site.ui.stock') }}</span><span class="text-[#5A625F]">{{ __('site.ui.today') }}</span></div>
            <ul class="mt-3 flex-1 space-y-2 text-[11px]">
                @foreach([[0, 420, 'ok'], [1, 36, 'low'], [2, 180, 'exp']] as [$k, $q, $st])
                    <li class="flex items-center justify-between gap-2 border-b border-[#E5E8E3] pb-2 last:border-0"><span class="truncate font-medium">{{ __('site.ui.items')[$k] ?? '' }}</span><span class="gx-st gx-st-{{ $st }}">{{ __('site.ui.st_'.$st) }}</span></li>
                @endforeach
            </ul>
        </div>
        @break
    @default
        {{-- A sale, saved offline and synced later, on deep green --}}
        <div class="band-pine flex h-full flex-col justify-between p-5">
            <div class="flex items-center justify-between text-xs"><span class="font-semibold">{{ __('site.ui.invoice') }} #{{ $n('2381') }}</span><span class="opacity-70">{{ __('site.ui.today') }}</span></div>
            <div class="space-y-1.5 text-[11px] opacity-80">
                <p class="flex justify-between"><span>{{ __('site.ui.items')[0] ?? '' }} × {{ $n('2') }}</span><span>৳{{ $n('40') }}</span></p>
                <p class="flex justify-between"><span>{{ __('site.ui.items')[2] ?? '' }} × {{ $n('1') }}</span><span>৳{{ $n('120') }}</span></p>
            </div>
            <div class="flex items-end justify-between">
                <span class="font-display text-2xl font-semibold leading-none">৳{{ $n('4,820') }}</span>
                <span class="inline-flex items-center gap-1 text-xs font-semibold text-[var(--gx-accent-fixed)]"><x-site.icon name="cloud-arrow-up" class="h-4 w-4" />{{ __('site.ui.synced') }}</span>
            </div>
        </div>
@endswitch
