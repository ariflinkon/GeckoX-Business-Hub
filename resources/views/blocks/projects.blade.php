@php
    $q = \App\Models\Project::active();
    if (!empty($d['division']) && $d['division'] !== 'all') $q->where('division', $d['division']);
    $items = $q->limit((int) ($d['limit'] ?? 4) ?: 4)->get();
@endphp
@if($items->isNotEmpty())
<x-site.section :d="$d">
    <div class="container-x">
        <x-site.section-head :d="$d" :href="route('work.index')" />
        <div class="mt-12 grid gap-x-6 gap-y-12 md:grid-cols-2">
            @foreach($items as $p)
                @include('site.partials.project-card', ['p' => $p, 'big' => $loop->first && $items->count() % 2 === 1])
            @endforeach
        </div>
    </div>
</x-site.section>
@endif
