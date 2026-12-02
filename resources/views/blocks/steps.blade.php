@php($items = collect($d['items'] ?? []))
@php($dark = ($d['background'] ?? '') === 'dark')
<x-site.section :d="$d">
    <div class="container-x">
    @if(($d['style'] ?? 'timeline') === 'split')
        {{-- After Brain Station 23's process section: what we promise on the left (stays in view), the steps on the right. --}}
        <div class="grid gap-14 lg:grid-cols-2 lg:gap-20">
            <div class="reveal lg:sticky lg:top-28 lg:self-start">
                @if($e = t($d['eyebrow'] ?? null))<p class="eyebrow">{{ $e }}</p>@endif
                <h2 class="mt-3 font-display text-3xl font-semibold leading-[1.1] tracking-tight sm:text-4xl lg:text-[2.6rem]" style="letter-spacing:-.025em">{!! heading_html(t($d['heading'] ?? null)) !!}</h2>
                @if($sub = t($d['subheading'] ?? null))<p class="mt-5 max-w-lg text-[16.5px] leading-relaxed {{ $dark ? 'text-paper/65' : 'text-muted' }}">{{ $sub }}</p>@endif
                @if(!empty($d['button_label']) && t($d['button_label']))
                    <div class="mt-8"><x-site.button :label="$d['button_label']" :url="$d['button_url'] ?? '/contact'" :variant="$dark ? 'accent' : 'dark'" /></div>
                @endif
                @if(!empty($d['image']))<img src="{{ media($d['image']) }}" alt="" class="mt-12 aspect-[4/3] w-full rounded-[12px] object-cover" loading="lazy">@endif
            </div>
            <ol class="space-y-14">
                @foreach($items as $i => $it)
                    <li class="reveal" style="--d:{{ $i * 60 }}ms">
                        <x-site.icon :name="($it['icon'] ?? null) ?: (['chat-bubble-left-right', 'document-check', 'wrench-screwdriver', 'rocket-launch'][$i] ?? 'check-circle')" class="h-8 w-8 {{ $dark ? 'text-accent' : 'text-primary' }}" />
                        <p class="mt-5 flex flex-wrap items-center gap-3 text-sm">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $dark ? 'bg-accent text-dark' : 'bg-primary text-primary-ink' }}">{{ __('site.home.step', ['n' => bn_digits($i + 1)]) }}</span>
                            @if($meta = t($it['meta'] ?? null))<span class="font-medium {{ $dark ? 'text-accent' : 'text-primary' }}">{{ $meta }}</span>@endif
                        </p>
                        <h3 class="mt-3 font-display text-[1.6rem] font-semibold leading-tight tracking-tight">{{ t($it['title'] ?? null) }}</h3>
                        <p class="mt-3 max-w-xl text-[15px] leading-relaxed {{ $dark ? 'text-paper/65' : 'text-muted' }}">{{ t($it['text'] ?? null) }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    @elseif(($d['style'] ?? 'timeline') === 'path')
        {{-- A centred path: one dashed line down the middle, a round icon on it for each step, the steps taking turns left and right. --}}
        <div class="reveal mx-auto max-w-2xl text-center">
            @if($e = t($d['eyebrow'] ?? null))<p class="eyebrow justify-center">{{ $e }}</p>@endif
            <h2 class="mt-3 font-display text-3xl font-semibold leading-[1.1] tracking-tight sm:text-4xl lg:text-[2.6rem]" style="letter-spacing:-.025em">{!! heading_html(t($d['heading'] ?? null)) !!}</h2>
            @if($sub = t($d['subheading'] ?? null))<p class="mx-auto mt-5 max-w-xl text-[16.5px] leading-relaxed {{ $dark ? 'text-paper/65' : 'text-muted' }}">{{ $sub }}</p>@endif
        </div>
        <ol class="gx-path relative mx-auto mt-14 max-w-5xl lg:mt-16">
            @foreach($items as $i => $it)
                <li class="gx-path-step reveal" style="--d:{{ $i * 70 }}ms">
                    <span class="gx-path-node grid h-14 w-14 place-items-center rounded-full"><x-site.icon :name="($it['icon'] ?? null) ?: (['chat-bubble-left-right', 'document-check', 'wrench-screwdriver', 'rocket-launch'][$i] ?? 'check-circle')" class="h-6 w-6" /></span>
                    <div class="gx-path-body">
                        <p class="text-xs font-semibold uppercase tracking-[.14em] {{ $dark ? 'text-accent' : 'text-primary' }}">{{ __('site.home.step', ['n' => bn_digits($i + 1)]) }}@if($meta = t($it['meta'] ?? null))<span class="{{ $dark ? 'text-paper/55' : 'text-muted' }}"> · {{ $meta }}</span>@endif</p>
                        <h3 class="mt-2.5 font-display text-[1.45rem] font-semibold leading-tight tracking-tight">{{ t($it['title'] ?? null) }}</h3>
                        <p class="mt-2.5 text-[15px] leading-relaxed {{ $dark ? 'text-paper/65' : 'text-muted' }}">{{ t($it['text'] ?? null) }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
        @if(!empty($d['button_label']) && t($d['button_label']))
            <div class="reveal mt-14 text-center"><x-site.button :label="$d['button_label']" :url="$d['button_url'] ?? '/contact'" :variant="$dark ? 'accent' : 'dark'" /></div>
        @endif
    @else
        <x-site.section-head :d="$d" />
        {{-- A timeline: one line, one node per step, the step's timing above it --}}
        <ol class="relative mt-14 grid gap-10 md:gap-6 md:grid-cols-{{ min(4, max(2, $items->count())) }}">
            <span aria-hidden="true" class="absolute left-[19px] top-2 bottom-2 w-px md:left-0 md:right-0 md:top-[19px] md:bottom-auto md:h-px md:w-auto {{ $dark ? 'bg-white/12' : 'bg-line' }}"></span>
            @foreach($items as $i => $it)
                <li class="reveal relative grid grid-cols-[40px_1fr] gap-5 md:block" style="--d:{{ $i * 90 }}ms">
                    <span class="relative z-10 grid h-10 w-10 place-items-center rounded-full font-mono text-xs font-semibold {{ $loop->first ? 'bg-accent text-dark' : ($dark ? 'border border-white/20 bg-dark text-paper' : 'border border-line bg-paper text-ink') }}">{{ bn_digits(str_pad($i + 1, 2, '0', STR_PAD_LEFT)) }}</span>
                    <div class="md:mt-7 md:pr-6">
                        @if($meta = t($it['meta'] ?? null))<p class="text-xs font-semibold {{ $dark ? 'text-accent' : 'text-primary' }}">{{ $meta }}</p>@endif
                        <h3 class="mt-2 font-display text-xl font-semibold leading-snug">{{ t($it['title'] ?? null) }}</h3>
                        <p class="mt-2 text-sm leading-relaxed {{ $dark ? 'text-paper/60' : 'text-muted' }}">{{ t($it['text'] ?? null) }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
        @if(!empty($d['button_label']) && t($d['button_label']))
            <div class="reveal mt-12"><x-site.button :label="$d['button_label']" :url="$d['button_url'] ?? '/contact'" :variant="$dark ? 'accent' : 'dark'" /></div>
        @endif
    @endif
    </div>
</x-site.section>
