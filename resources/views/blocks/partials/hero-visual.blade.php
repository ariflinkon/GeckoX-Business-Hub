{{-- Homepage hero visual when no image is uploaded: one clean app window straight on the page, with two floating notes.
     The figures are an example and say so; wording comes from lang/{locale}/site.php → ui. --}}
@php
    $orders = [142, 158, 151, 183, 196, 213, 241];
    $w = 400; $h = 140; $top = 14; $bottom = 122; $min = 100; $max = 260;
    $pts = collect($orders)->values()->map(fn ($v, $i) => [round(8 + $i * (($w - 16) / 6), 1), round($bottom - ($v - $min) / ($max - $min) * ($bottom - $top), 1)]);
    $line = 'M'.$pts[0][0].' '.$pts[0][1];
    for ($i = 0; $i < count($pts) - 1; $i++) {
        $p0 = $pts[max(0, $i - 1)]; $p1 = $pts[$i]; $p2 = $pts[$i + 1]; $p3 = $pts[min(count($pts) - 1, $i + 2)];
        $line .= sprintf(' C%.1f %.1f %.1f %.1f %.1f %.1f', $p1[0] + ($p2[0] - $p0[0]) / 6, $p1[1] + ($p2[1] - $p0[1]) / 6, $p2[0] - ($p3[0] - $p1[0]) / 6, $p2[1] - ($p3[1] - $p1[1]) / 6, $p2[0], $p2[1]);
    }
    $last = $pts->last();
    $days = __('site.ui.days');
    $n = fn ($v) => bn_digits($v);
@endphp
<div class="relative mx-auto max-w-[560px] lg:mr-0" aria-hidden="true">
    {{-- The app window sits straight on the page: no coloured panel behind it --}}
    <div class="frame relative">
        <div class="frame-bar"><i></i><i></i><i></i><span class="ml-auto text-[11px] text-muted">{{ __('site.ui.example') }}</span></div>
        <div class="p-5 sm:p-7">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-[15px] font-semibold text-ink">{{ __('site.ui.report') }}</p>
                    <p class="text-[12.5px] text-muted">{{ __('site.ui.last7') }}</p>
                </div>
                <div class="flex rounded-full bg-surface p-0.5 text-[12px] font-medium">
                    <span class="rounded-full bg-ink px-2.5 py-1 text-paper">Meta</span><span class="px-2.5 py-1 text-muted">Google</span><span class="px-2.5 py-1 text-muted">TikTok</span>
                </div>
            </div>
            <div class="mt-6 grid grid-cols-3 gap-4">
                @foreach([['orders', $n('1,284'), '+18%'], ['cpo', '৳'.$n('86'), '−12%'], ['roas', $n('4.6').'×', '+0.8']] as [$k, $v, $delta])
                    <div>
                        <p class="truncate text-[11.5px] text-muted sm:text-[12.5px]">{{ __('site.ui.'.$k) }}</p>
                        <p class="mt-1 font-display text-[22px] font-semibold leading-none tracking-tight text-ink sm:text-[28px]">{{ $v }}</p>
                        <p class="mt-1.5 text-[12px] font-semibold text-primary">{{ $n($delta) }}</p>
                    </div>
                @endforeach
            </div>
            <div class="mt-6">
                <svg viewBox="0 0 {{ $w }} {{ $h }}" class="block h-auto w-full overflow-visible">
                    @foreach([0, 1, 2] as $g)<line x1="0" x2="{{ $w }}" y1="{{ $top + $g * (($bottom - $top) / 2) }}" y2="{{ $top + $g * (($bottom - $top) / 2) }}" stroke="var(--gx-line)"/>@endforeach
                    <path d="{{ $line }} L{{ $last[0] }} {{ $h }} L{{ $pts[0][0] }} {{ $h }} Z" fill="var(--gx-accent-fixed)" fill-opacity=".28" class="gx-fade"/>
                    <path d="{{ $line }}" fill="none" stroke="var(--gx-ink)" stroke-width="2.25" stroke-linecap="round" class="draw"/>
                    <circle cx="{{ $last[0] }}" cy="{{ $last[1] }}" r="5" fill="var(--gx-accent-fixed)" stroke="var(--gx-ink)" stroke-width="2" class="gx-fade"/>
                </svg>
                <div class="mt-2 flex justify-between text-[11px] text-muted">@foreach($days as $d)<span>{{ $d }}</span>@endforeach</div>
            </div>
        </div>
    </div>

    {{-- Order alert --}}
    <div class="float-y absolute -left-6 -bottom-8 hidden w-[244px] rounded-[10px] border border-line bg-paper p-4 shadow-[0_24px_48px_-20px_rgba(0,0,0,.3)] sm:block lg:-left-14">
        <div class="flex items-center gap-2.5">
            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-ink text-paper"><x-site.icon name="shopping-bag" class="h-4 w-4" /></span>
            <span class="min-w-0 flex-1">
                <span class="block text-[13px] font-semibold text-ink">{{ __('site.ui.new_order') }} #{{ $n('1042') }}</span>
                <span class="block text-[12px] text-muted">{{ __('site.ui.paid_bkash') }} · ৳{{ $n('2,450') }}</span>
            </span>
        </div>
        <p class="mt-3 flex items-center gap-1.5 border-t border-line pt-3 text-[12px] font-medium text-primary"><x-site.icon name="check-circle" class="h-4 w-4" />{{ __('site.ui.sms_sent') }}</p>
    </div>

    {{-- Live visitors chip --}}
    <div class="float-y absolute -bottom-5 right-6 hidden items-center gap-2 rounded-full border border-line bg-paper px-3.5 py-2 text-[12.5px] font-semibold text-ink shadow-[0_16px_32px_-16px_rgba(0,0,0,.3)] sm:flex" style="animation-delay:-3s">
        <span class="gx-pulse" aria-hidden="true"></span>{{ __('site.ui.live', ['n' => $n('38')]) }}
    </div>
</div>
