@php($pts = collect($d['points'] ?? [])->map(fn ($p) => t($p['text'] ?? null))->filter())
<x-site.section :d="$d">
    <div class="container-x grid gap-12 lg:grid-cols-2 lg:gap-20 items-start">
        <div>
            <x-site.heading :d="$d" />
            @if($pts->isNotEmpty())
                <ul class="mt-8 grid gap-3 reveal">
                    @foreach($pts as $p)<li class="flex gap-3 text-lg"><span class="mt-2.5 h-2 w-2 shrink-0 rounded-full bg-primary"></span>{{ $p }}</li>@endforeach
                </ul>
            @endif
        </div>
        <div class="reveal">
            @include('site.partials.lead-form', [
                'source' => 'landing:'.(request()->path()),
                'division' => $d['division'] ?? null,
                'service' => ($d['service_interest'] ?? null) ?: request('service'),
                'button' => t($d['button_label'] ?? null),
                'compact' => !empty($d['compact']),
            ])
        </div>
    </div>
</x-site.section>
