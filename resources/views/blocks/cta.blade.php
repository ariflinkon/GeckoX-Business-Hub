@php($style = $d['style'] ?? 'dark')
<section class="py-10 md:py-14">
    <div class="container-x">
        <div class="reveal relative overflow-hidden rounded-[calc(var(--gx-radius)*1.6)] px-7 py-14 md:px-14 md:py-20 {{ $style === 'accent' ? 'bg-accent text-ink' : ($style === 'primary' ? 'bg-primary text-primary-ink' : 'bg-dark text-paper') }}">
            <svg class="pointer-events-none absolute -right-10 -bottom-16 h-72 w-72 opacity-[.12]" viewBox="0 0 40 40" aria-hidden="true"><path d="M12 11 L28 29" stroke="currentColor" stroke-width="4" stroke-linecap="round"/><path d="M28 11 C 22 17, 19 20, 15.5 24.5 C 13.6 27, 14.6 30.2, 17.6 29.6" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"/></svg>
            <div class="relative grid gap-8 md:grid-cols-[1.5fr_auto] md:items-end">
                <div>
                    <h2 class="font-display text-3xl md:text-5xl font-semibold tracking-tight leading-[1.05]" style="letter-spacing:-.025em">{!! nl2br(e(t($d['heading'] ?? null))) !!}</h2>
                    @if($s = t($d['text'] ?? null))<p class="mt-4 max-w-xl text-lg opacity-75">{{ $s }}</p>@endif
                </div>
                <div class="flex flex-wrap gap-3">
                    <x-site.button :label="$d['primary_label'] ?? null" :url="$d['primary_url'] ?? null" :variant="$style === 'accent' ? 'dark' : 'accent'" />
                    <x-site.button :label="$d['secondary_label'] ?? null" :url="$d['secondary_url'] ?? null" :variant="$style === 'accent' ? 'ghost' : 'ghost-light'" />
                </div>
            </div>
        </div>
    </div>
</section>
