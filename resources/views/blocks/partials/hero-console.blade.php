{{-- Homepage hero visual: a campaign report, a deploy log and an order alert, built in code (no stock images).
     Figures are labelled as sample data; wording comes from lang/{locale}/site.php → ui. --}}
@php
    $orders = [142, 158, 151, 183, 196, 213, 241];
    $w = 400; $h = 150; $top = 18; $bottom = 128;
    $min = 100; $max = 260;
    $pts = collect($orders)->values()->map(fn ($v, $i) => [round(12 + $i * (($w - 24) / 6), 1), round($bottom - ($v - $min) / ($max - $min) * ($bottom - $top), 1)]);
    // Smooth line through the points (Catmull-Rom to Bezier)
    $line = 'M'.$pts[0][0].' '.$pts[0][1];
    for ($i = 0; $i < count($pts) - 1; $i++) {
        $p0 = $pts[max(0, $i - 1)]; $p1 = $pts[$i]; $p2 = $pts[$i + 1]; $p3 = $pts[min(count($pts) - 1, $i + 2)];
        $line .= sprintf(' C%.1f %.1f %.1f %.1f %.1f %.1f', $p1[0] + ($p2[0] - $p0[0]) / 6, $p1[1] + ($p2[1] - $p0[1]) / 6, $p2[0] - ($p3[0] - $p1[0]) / 6, $p2[1] - ($p3[1] - $p1[1]) / 6, $p2[0], $p2[1]);
    }
    $area = $line.' L'.$pts->last()[0].' '.$h.' L'.$pts[0][0].' '.$h.' Z';
    $last = $pts->last();
    $days = __('site.ui.days');
    $n = fn ($v) => bn_digits($v);
@endphp
<div class="relative mx-auto w-full max-w-[560px] sm:mt-16 lg:max-w-none" aria-hidden="true">
    {{-- Campaign report --}}
    <div class="frame relative">
        <div class="frame-bar"><i></i><i></i><i></i><span class="frame-url">reports / meta-ads / weekly</span><span class="chip-d ml-auto hidden !py-0 !text-[10px] sm:inline-flex">{{ __('site.ui.sample') }}</span></div>
        <div class="p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-[13.5px] font-semibold text-paper">{{ __('site.ui.report') }}</p>
                    <p class="text-[11.5px] text-paper/45">{{ __('site.ui.last7') }}</p>
                </div>
                <div class="flex gap-1.5 text-[11px]">
                    <span class="chip-d chip-lime">Meta</span><span class="chip-d">Google</span><span class="chip-d">TikTok</span>
                </div>
            </div>
            <div class="mt-4 grid grid-cols-3 gap-px overflow-hidden rounded-lg border border-white/[0.08] bg-white/[0.08]">
                @foreach([['orders', $n('1,284'), '+18%', true], ['cpo', '৳'.$n('86'), '−12%', true], ['roas', $n('4.6').'×', '+0.8', true]] as [$k, $v, $delta, $good])
                    <div class="bg-dark-2 p-3">
                        <p class="truncate text-[10.5px] text-paper/45 sm:text-[11px]">{{ __('site.ui.'.$k) }}</p>
                        <p class="mt-1 font-display text-[19px] font-semibold leading-none tracking-tight text-paper sm:text-[22px]">{{ $v }}</p>
                        <p class="mt-1.5 font-mono text-[10.5px] text-accent">{{ $n($delta) }}</p>
                    </div>
                @endforeach
            </div>
            <div class="relative mt-4">
                <svg viewBox="0 0 {{ $w }} {{ $h }}" class="block h-auto w-full overflow-visible">
                    <defs>
                        <linearGradient id="gx-area" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="var(--gx-accent)" stop-opacity=".28"/><stop offset="1" stop-color="var(--gx-accent)" stop-opacity="0"/></linearGradient>
                    </defs>
                    @foreach([0, 1, 2, 3] as $g)<line x1="0" x2="{{ $w }}" y1="{{ $top + $g * (($bottom - $top) / 3) }}" y2="{{ $top + $g * (($bottom - $top) / 3) }}" stroke="currentColor" class="text-white/[0.06]" stroke-dasharray="2 4"/>@endforeach
                    <path d="{{ $area }}" fill="url(#gx-area)"/>
                    <path d="{{ $line }}" fill="none" stroke="var(--gx-accent)" stroke-width="2.2" stroke-linecap="round" class="draw"/>
                    <line x1="{{ $last[0] }}" x2="{{ $last[0] }}" y1="{{ $last[1] }}" y2="{{ $h }}" stroke="var(--gx-accent)" stroke-opacity=".35" stroke-dasharray="2 3"/>
                    <circle cx="{{ $last[0] }}" cy="{{ $last[1] }}" r="9" fill="var(--gx-accent)" fill-opacity=".18"/>
                    <circle cx="{{ $last[0] }}" cy="{{ $last[1] }}" r="4" fill="var(--gx-accent)" stroke="var(--color-dark-2)" stroke-width="2"/>
                </svg>
                <div class="absolute right-[7%] top-[6%] rounded-md border border-white/10 bg-dark px-2 py-1 font-mono text-[10.5px] text-paper/80 shadow-lg">{{ $days[6] }} · {{ __('site.ui.orders_n', ['n' => $n('241')]) }}</div>
                <div class="mt-1.5 flex justify-between font-mono text-[10px] text-paper/35">@foreach($days as $d)<span>{{ $d }}</span>@endforeach</div>
            </div>
        </div>
    </div>

    {{-- Deploy log --}}
    <div class="frame absolute -bottom-14 -left-8 hidden w-[300px] sm:block xl:-left-14">
        <div class="frame-bar !h-7"><i></i><i></i><i></i><span class="ml-2 font-mono text-[10px] text-paper/40">~/client-shop</span></div>
        <div class="code !text-[11.5px] !leading-[1.85] px-4 py-3">
            <p><span class="k">$</span> <span class="f">git push</span> production main</p>
            <p><span class="k">✓</span> {{ __('site.ui.tests') }} <span class="c">41/41</span></p>
            <p><span class="k">✓</span> {{ __('site.ui.build') }} <span class="c">1.8s</span></p>
            <p><span class="k">✓</span> {{ __('site.ui.live') }} <span class="s">shop.example.com.bd</span></p>
            <p><span class="k">$</span> <span class="caret"></span></p>
        </div>
    </div>

    {{-- Order alert --}}
    <div class="float-y absolute -right-6 -top-[76px] hidden w-[250px] rounded-xl sm:block border border-white/10 bg-dark-3/95 p-3.5 shadow-[0_20px_40px_-20px_rgba(0,0,0,.8)] backdrop-blur">
        <div class="flex items-center gap-2.5">
            <span class="live-dot"></span>
            <p class="text-[12.5px] font-semibold text-paper">{{ __('site.ui.new_order') }} #{{ $n('1042') }}</p>
            <p class="ml-auto font-mono text-[10.5px] text-paper/40">{{ __('site.ui.now') }}</p>
        </div>
        <div class="mt-2.5 flex items-center justify-between rounded-lg bg-white/[0.04] px-3 py-2">
            <span class="text-[12px] text-paper/60">{{ __('site.ui.paid_bkash') }}</span>
            <span class="font-display text-[15px] font-semibold text-paper">৳{{ $n('2,450') }}</span>
        </div>
        <p class="mt-2 flex items-center gap-1.5 text-[11.5px] text-accent"><svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor"><path d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4l3.3 3.3 7.3-7.3a1 1 0 0 1 1.4 0Z"/></svg>{{ __('site.ui.sms_sent') }}</p>
    </div>
</div>
