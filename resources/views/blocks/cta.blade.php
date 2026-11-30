{{-- In-page call to action: a light, bordered band, so it never competes with the dark footer that follows. --}}
@php($style = $d['style'] ?? 'dark')
<section class="py-10 md:py-14">
    <div class="container-x">
        <div class="reveal grid gap-6 rounded-[var(--gx-radius)] border p-7 md:grid-cols-[1.4fr_auto] md:items-center md:gap-10 md:p-10 {{ $style === 'accent' ? 'border-transparent bg-accent text-ink' : ($style === 'primary' ? 'border-transparent bg-primary text-primary-ink' : 'border-line bg-surface') }}">
            <div>
                <h2 class="font-display text-2xl font-semibold leading-[1.1] tracking-tight md:text-[2rem]" style="letter-spacing:-.02em">{!! nl2br(e(t($d['heading'] ?? null))) !!}</h2>
                @if($s = t($d['text'] ?? null))<p class="mt-3 max-w-xl text-[16px] leading-relaxed {{ $style === 'dark' ? 'text-muted' : 'opacity-80' }}">{{ $s }}</p>@endif
            </div>
            <div class="flex flex-wrap gap-3">
                <x-site.button :label="$d['primary_label'] ?? null" :url="$d['primary_url'] ?? null" variant="dark" />
                <x-site.button :label="$d['secondary_label'] ?? null" :url="$d['secondary_url'] ?? null" variant="ghost" />
            </div>
        </div>
    </div>
</section>
