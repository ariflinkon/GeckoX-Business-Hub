<x-site.section :d="$d">
    <div class="container-x">
        <x-site.heading :d="$d" />
        <div class="mt-12 grid gap-4 lg:grid-cols-2">
            @foreach(['studio', 'technology'] as $div)
                @php($pts = collect($d[$div.'_points'] ?? [])->map(fn ($p) => t($p['text'] ?? null))->filter())
                <article class="reveal group relative flex flex-col overflow-hidden rounded-[var(--gx-radius)] {{ $div === 'studio' ? 'bg-dark text-paper' : 'bg-surface border border-line' }} p-8 md:p-10">
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-xs opacity-60">{{ $div === 'studio' ? '01' : '02' }} / {{ strtoupper($div) }}</span>
                        <span class="h-3 w-3 rounded-full bg-{{ $div }}"></span>
                    </div>
                    <h3 class="mt-10 font-display text-3xl md:text-4xl font-semibold tracking-tight" style="letter-spacing:-.02em">{{ t($d[$div.'_title'] ?? null) ?: division_name($div) }}</h3>
                    <p class="mt-4 text-lg leading-relaxed {{ $div === 'studio' ? 'text-paper/70' : 'text-muted' }}">{{ t($d[$div.'_text'] ?? null) }}</p>
                    @if($pts->isNotEmpty())
                        <ul class="mt-8 grid gap-px overflow-hidden rounded-[var(--gx-radius)] {{ $div === 'studio' ? 'bg-white/10' : 'bg-line' }} sm:grid-cols-2">
                            @foreach($pts as $p)
                                <li class="{{ $div === 'studio' ? 'bg-dark' : 'bg-surface' }} px-4 py-3.5 text-[15px] flex items-center gap-2.5"><span class="text-{{ $div }}">↗</span>{{ $p }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="mt-auto pt-10">
                        <a href="{{ url($d[$div.'_url'] ?? '/'.$div) }}" class="btn {{ $div === 'studio' ? 'btn-accent' : 'btn-dark' }}">{{ t($d[$div.'_button'] ?? null) ?: __('site.common.learn_more') }} <span aria-hidden="true">→</span></a>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</x-site.section>
