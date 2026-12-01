@php($items = collect($d['items'] ?? []))
@php($dark = ($d['background'] ?? '') === 'dark')
<x-site.section :d="$d">
    <div class="container-x">
        <x-site.section-head :d="$d" />
        {{-- A timeline: one line, one node per step, the step's timing above it --}}
        <ol class="relative mt-14 grid gap-10 md:gap-6 md:grid-cols-{{ min(4, max(2, $items->count())) }}">
            <span aria-hidden="true" class="absolute left-[19px] top-2 bottom-2 w-px md:left-0 md:right-0 md:top-[19px] md:bottom-auto md:h-px md:w-auto {{ $dark ? 'bg-white/12' : 'bg-line' }}"></span>
            @foreach($items as $i => $it)
                <li class="reveal relative grid grid-cols-[40px_1fr] gap-5 md:block" style="--d:{{ $i * 90 }}ms">
                    <span class="relative z-10 grid h-10 w-10 place-items-center rounded-full font-mono text-[13px] font-semibold {{ $loop->first ? 'bg-accent text-dark' : ($dark ? 'border border-white/20 bg-dark text-paper' : 'border border-line bg-paper text-ink') }}">{{ bn_digits(str_pad($i + 1, 2, '0', STR_PAD_LEFT)) }}</span>
                    <div class="md:mt-7 md:pr-6">
                        @if($meta = t($it['meta'] ?? null))<p class="text-[13px] font-semibold {{ $dark ? 'text-accent' : 'text-primary' }}">{{ $meta }}</p>@endif
                        <h3 class="mt-2 font-display text-xl font-semibold leading-snug">{{ t($it['title'] ?? null) }}</h3>
                        <p class="mt-2 text-[15px] leading-relaxed {{ $dark ? 'text-paper/60' : 'text-muted' }}">{{ t($it['text'] ?? null) }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
        @if(!empty($d['button_label']) && t($d['button_label']))
            <div class="reveal mt-12"><x-site.button :label="$d['button_label']" :url="$d['button_url'] ?? '/contact'" :variant="$dark ? 'accent' : 'dark'" /></div>
        @endif
    </div>
</x-site.section>
