@php
    $style = $d['style'] ?? 'split';
    $division = $d['division'] ?? null;
    $points = collect($d['points'] ?? [])->map(fn ($p) => t($p['text'] ?? null))->filter();
@endphp
@if($style === 'home')
<section class="grain relative overflow-hidden border-b border-line">
    <div class="container-x pt-14 pb-16 md:pt-20 md:pb-24">
        <div class="grid gap-12 lg:grid-cols-[1.25fr_1fr] lg:gap-16 items-end">
            <div>
                @if($e = t($d['eyebrow'] ?? null))
                    <p class="eyebrow reveal">{{ $e }}</p>
                @endif
                <h1 class="reveal mt-6 font-display font-semibold text-[2.7rem] leading-[1] sm:text-6xl lg:text-[5.4rem] tracking-tight" style="letter-spacing:-.035em">
                    {!! nl2br(e(t($d['heading'] ?? null))) !!}
                </h1>
                @if($s = t($d['subheading'] ?? null))
                    <p class="reveal mt-7 max-w-xl text-lg md:text-xl leading-relaxed text-muted">{{ $s }}</p>
                @endif
                <div class="reveal mt-9 flex flex-wrap gap-3">
                    <x-site.button :label="$d['primary_label'] ?? null" :url="$d['primary_url'] ?? null" variant="primary" />
                    <x-site.button :label="$d['secondary_label'] ?? null" :url="$d['secondary_url'] ?? null" variant="ghost" />
                </div>
                @if($points->isNotEmpty())
                    <ul class="reveal mt-10 flex flex-wrap gap-x-6 gap-y-2 text-sm text-muted">
                        @foreach($points as $p)
                            <li class="flex items-center gap-2"><svg class="h-4 w-4 text-primary" viewBox="0 0 20 20" fill="currentColor"><path d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4l3.3 3.3 7.3-7.3a1 1 0 0 1 1.4 0Z"/></svg>{{ $p }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="grid gap-3 reveal">
                @foreach(['studio', 'technology'] as $div)
                    @php($svc = \App\Models\Service::active()->where('division', $div)->limit(4)->get())
                    <a href="{{ url('/'.$div) }}" class="group card relative overflow-hidden p-6 transition hover:-translate-y-0.5 hover:shadow-[0_20px_40px_-24px_rgba(0,0,0,.35)]">
                        <div class="absolute inset-y-0 left-0 w-1 bg-{{ $div }}"></div>
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <span class="tag tag-{{ $div }}">{{ division_name($div) }}</span>
                                <p class="mt-3 font-display text-xl font-semibold leading-snug">{{ t($d[$div.'_line'] ?? null) }}</p>
                            </div>
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full border border-line transition group-hover:bg-ink group-hover:text-paper group-hover:border-ink">→</span>
                        </div>
                        @if($svc->isNotEmpty())
                            <div class="mt-5 flex flex-wrap gap-1.5">
                                @foreach($svc as $s)<span class="rounded-full bg-paper px-2.5 py-1 text-[12.5px] text-ink/75">{{ $s->tr('title') }}</span>@endforeach
                            </div>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</section>
@elseif($style === 'centered')
<x-site.section :d="$d" class="grain border-b border-line" pad="pt-20 pb-20 md:pt-28 md:pb-24">
    <div class="container-x text-center">
        @if($division)<span class="tag tag-{{ $division }} reveal">{{ division_name($division) }}</span>@elseif($e = t($d['eyebrow'] ?? null))<p class="eyebrow reveal justify-center">{{ $e }}</p>@endif
        <h1 class="reveal mx-auto mt-6 max-w-4xl font-display font-semibold text-4xl sm:text-6xl lg:text-7xl leading-[1.02] tracking-tight" style="letter-spacing:-.035em">{!! nl2br(e(t($d['heading'] ?? null))) !!}</h1>
        @if($s = t($d['subheading'] ?? null))<p class="reveal mx-auto mt-6 max-w-2xl text-lg md:text-xl text-muted leading-relaxed">{{ $s }}</p>@endif
        <div class="reveal mt-9 flex flex-wrap justify-center gap-3">
            <x-site.button :label="$d['primary_label'] ?? null" :url="$d['primary_url'] ?? null" variant="primary" />
            <x-site.button :label="$d['secondary_label'] ?? null" :url="$d['secondary_url'] ?? null" variant="ghost" />
        </div>
    </div>
</x-site.section>
@else
{{-- split / division --}}
<section class="relative overflow-hidden border-b border-line {{ $division ? 'bg-dark text-paper' : 'grain' }}">
    @if($division)
        <div class="pointer-events-none absolute -right-24 -top-24 h-[420px] w-[420px] rounded-full opacity-25 blur-3xl bg-{{ $division }}"></div>
    @endif
    <div class="container-x relative grid gap-12 py-16 md:py-24 lg:grid-cols-[1.15fr_1fr] lg:items-center">
        <div>
            @if($division)
                <span class="inline-flex items-center gap-2 rounded-full border border-white/15 px-3 py-1 text-sm reveal"><span class="h-2 w-2 rounded-full bg-{{ $division }}"></span>{{ division_name($division) }}</span>
            @elseif($e = t($d['eyebrow'] ?? null))
                <p class="eyebrow reveal">{{ $e }}</p>
            @endif
            <h1 class="reveal mt-6 font-display font-semibold text-4xl sm:text-6xl lg:text-[4.4rem] leading-[1.02] tracking-tight" style="letter-spacing:-.035em">{!! nl2br(e(t($d['heading'] ?? null))) !!}</h1>
            @if($s = t($d['subheading'] ?? null))<p class="reveal mt-6 max-w-xl text-lg md:text-xl leading-relaxed {{ $division ? 'text-paper/70' : 'text-muted' }}">{{ $s }}</p>@endif
            <div class="reveal mt-9 flex flex-wrap gap-3">
                <x-site.button :label="$d['primary_label'] ?? null" :url="$d['primary_url'] ?? null" :variant="$division ? 'accent' : 'primary'" />
                <x-site.button :label="$d['secondary_label'] ?? null" :url="$d['secondary_url'] ?? null" :variant="$division ? 'ghost-light' : 'ghost'" />
            </div>
            @if($points->isNotEmpty())
                <ul class="reveal mt-10 grid gap-2.5 sm:grid-cols-2 text-[15px] {{ $division ? 'text-paper/75' : 'text-muted' }}">
                    @foreach($points as $p)<li class="flex gap-2.5"><span class="mt-2.5 h-1.5 w-1.5 shrink-0 rounded-full {{ $division ? 'bg-'.$division : 'bg-primary' }}"></span>{{ $p }}</li>@endforeach
                </ul>
            @endif
        </div>
        <div class="reveal">
            @if(!empty($d['image']))
                <img src="{{ media($d['image']) }}" alt="" class="w-full rounded-[var(--gx-radius)] border {{ $division ? 'border-white/10' : 'border-line' }} object-cover aspect-[4/3.4]">
            @elseif($division === 'studio')
                @include('blocks.partials.studio-visual')
            @elseif($division === 'technology')
                @include('blocks.partials.technology-visual')
            @endif
        </div>
    </div>
</section>
@endif
