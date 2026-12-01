{{-- Two divisions side by side as open columns: a heavy rule, the name, what it does, a short list, the next step. No boxes. --}}
<x-site.section :d="$d">
    <div class="container-x">
        <x-site.heading :d="$d" />
        <div class="mt-12 grid gap-x-16 gap-y-14 lg:grid-cols-2">
            @foreach(['studio', 'technology'] as $div)
                @php($pts = collect($d[$div.'_points'] ?? [])->map(fn ($p) => t($p['text'] ?? null))->filter())
                <article class="reveal group flex flex-col border-t-2 border-ink pt-7" style="--d:{{ $loop->index * 100 }}ms">
                    <p class="flex items-center gap-2.5 text-sm font-semibold text-muted"><span class="h-2.5 w-2.5 rounded-full bg-{{ $div }} {{ $div === 'studio' ? 'ring-1 ring-ink/20' : '' }}"></span>{{ is_bn() ? bn_digits('0'.($loop->index + 1)) : '0'.($loop->index + 1) }} · {{ division_name($div) }}</p>
                    <h3 class="mt-6 font-display text-3xl font-semibold tracking-tight text-ink md:text-4xl" style="letter-spacing:-.035em">{{ t($d[$div.'_title'] ?? null) ?: division_name($div) }}</h3>
                    <p class="mt-4 max-w-xl text-lg leading-relaxed text-muted">{{ t($d[$div.'_text'] ?? null) }}</p>
                    @if($pts->isNotEmpty())
                        <ul class="mt-8 grid gap-x-8 sm:grid-cols-2">
                            @foreach($pts as $p)
                                <li class="flex items-center gap-2.5 border-b border-line py-3.5 text-[15px] text-ink"><x-site.icon name="check-circle" class="h-[18px] w-[18px] shrink-0 text-primary" />{{ $p }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="mt-auto pt-9">
                        <a href="{{ url($d[$div.'_url'] ?? '/'.$div) }}" class="btn btn-dark !rounded-full !px-5">{{ t($d[$div.'_button'] ?? null) ?: __('site.common.learn_more') }} <span class="gx-arrow" aria-hidden="true">→</span></a>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</x-site.section>
