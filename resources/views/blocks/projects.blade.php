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
        <x-site.section-head :d="$d" :href="route('work.index')" :link="__('site.home.all_work')" />
        <div class="mt-12 grid gap-x-6 gap-y-12 md:grid-cols-2 lg:grid-cols-{{ min(3, $items->count()) }}">
            @foreach($items as $p)
                @include('site.partials.project-card', ['p' => $p, 'toneIndex' => $loop->index])
            @endforeach
        </div>
    </div>
</x-site.section>
@endif
