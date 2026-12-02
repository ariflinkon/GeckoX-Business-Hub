{{-- Portfolio: Admin → Projects (add, edit, drag to reorder). The full list lives on /work. --}}
@php
    $q = \App\Models\Project::active();
    if (!empty($d['division']) && $d['division'] !== 'all') $q->where('division', $d['division']);
    if (!empty($d['featured_only'])) $q->where('is_featured', true);
    $items = $q->limit((int) ($d['limit'] ?? 3) ?: 3)->get();
@endphp
@if($items->isNotEmpty())
<x-site.section :d="$d">
    <div class="container-x">
    @if(($d['style'] ?? 'cards') === 'tabs')
        {{-- After Brain Station 23's case studies: heading with the button opposite, the clients as tabs,
             then one project at a time: picture on the left, what we did and what it achieved on the right. --}}
        <div class="reveal flex flex-wrap items-end justify-between gap-6">
            <div class="max-w-2xl">
                @if($e = t($d['eyebrow'] ?? null))<p class="eyebrow">{{ $e }}</p>@endif
                <h2 class="mt-3 font-display text-3xl font-semibold leading-[1.1] tracking-tight sm:text-4xl lg:text-[2.6rem]" style="letter-spacing:-.025em">{!! heading_html(t($d['heading'] ?? null)) !!}</h2>
                @if($sub = t($d['subheading'] ?? null))<p class="mt-4 max-w-xl text-[16.5px] leading-relaxed text-muted">{{ $sub }}</p>@endif
            </div>
            <a href="{{ route('work.index') }}" class="btn btn-dark !px-5">{{ __('site.home.all_projects') }} <span class="gx-arrow" aria-hidden="true">→</span></a>
        </div>
        <div data-tabs class="reveal mt-12">
            <div class="flex gap-2 overflow-x-auto pb-1" role="tablist">
                @foreach($items as $p)
                    <button type="button" role="tab" data-tab="{{ $loop->index }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" class="gx-case-tab">{{ $p->client ?: $p->tr('title') }}</button>
                @endforeach
            </div>
            @foreach($items as $p)
                @php($tone = [['band-pine', 'text-spark'], ['keep-light bg-spark text-dark', ''], ['band-leaf', 'text-ink']][$loop->index % 3])
                <div role="tabpanel" data-panel="{{ $loop->index }}" @unless($loop->first) hidden @endunless class="mt-8 grid gap-10 lg:grid-cols-[1fr_1.15fr] lg:items-center lg:gap-14">
                    <a href="{{ $p->url() }}" class="block overflow-hidden rounded-[12px] aspect-[4/3] {{ $p->cover ? 'bg-surface' : $tone[0] }}">
                        @if($p->cover)
                            <img src="{{ media($p->cover) }}" alt="{{ $p->tr('title') }}" loading="lazy" class="h-full w-full object-cover">
                        @else
                            <span class="flex h-full flex-col justify-between p-7"><span class="text-xs font-semibold opacity-75">{{ $p->tr('industry') ?: division_name($p->division) }}</span><span class="font-display text-[2.4rem] font-bold leading-[1.02] {{ $tone[1] }}" style="letter-spacing:-.035em">{{ $p->client ?: $p->tr('title') }}</span></span>
                        @endif
                    </a>
                    <div>
                        <p class="text-sm font-medium text-primary">{{ collect([$p->tr('industry'), division_name($p->division)])->filter()->implode(' · ') }}</p>
                        <h3 class="mt-3 font-display text-[1.9rem] font-semibold leading-tight tracking-tight">{{ $p->tr('title') }}</h3>
                        @if($sum = $p->tr('summary'))<p class="mt-4 max-w-xl text-[15.5px] leading-relaxed text-muted">{{ $sum }}</p>@endif
                        <a href="{{ $p->url() }}" class="group mt-6 inline-flex items-center gap-1.5 text-sm font-semibold text-primary">{{ __('site.home.view_case') }} <span class="transition group-hover:translate-x-0.5" aria-hidden="true">→</span></a>
                        @if($res = collect($p->results ?? [])->filter(fn ($r) => !empty($r['value']))->take(2))
                            @if($res->isNotEmpty())
                                <dl class="mt-8 grid grid-cols-2 gap-8 border-t border-line pt-8">
                                    @foreach($res as $r)
                                        <div><dt class="font-display text-[2.6rem] font-medium leading-none tracking-tight text-primary">{{ bn_digits($r['value']) }}</dt><dd class="mt-2 text-sm text-muted">{{ t($r['label'] ?? null) }}</dd></div>
                                    @endforeach
                                </dl>
                            @endif
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <x-site.section-head :d="$d" :href="route('work.index')" :link="__('site.home.all_work')" />
        {{-- Three or more: the latest runs wide, the next ones sit in pairs under it --}}
        @php($wide = $items->count() >= 3 && $items->count() % 2 === 1)
        <div class="mt-12 grid gap-x-6 gap-y-12 md:grid-cols-2 {{ $wide ? '' : 'lg:grid-cols-'.min(3, $items->count()) }}">
            @foreach($items as $p)
                @include('site.partials.project-card', ['p' => $p, 'toneIndex' => $loop->index, 'big' => $wide && $loop->first])
            @endforeach
        </div>
    @endif
    </div>
</x-site.section>
@endif
