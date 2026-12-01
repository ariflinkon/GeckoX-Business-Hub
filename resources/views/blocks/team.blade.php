@php($members = \App\Models\TeamMember::active()->get())
@if($members->isNotEmpty())
<x-site.section :d="$d">
    <div class="container-x">
        <x-site.heading :d="$d" />
        <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($members as $m)
                <div class="reveal" style="--d:{{ ($loop->index % 4) * 70 }}ms">
                    <div class="aspect-[4/5] overflow-hidden rounded-[10px] bg-surface">
                        @if($m->photo)<img src="{{ media($m->photo) }}" alt="{{ $m->tr('name') }}" loading="lazy" class="h-full w-full object-cover grayscale hover:grayscale-0 transition duration-500">@else<div class="grid h-full place-items-center font-display text-5xl text-ink/20">{{ mb_substr($m->tr('name'), 0, 1) }}</div>@endif
                    </div>
                    <p class="mt-4 font-semibold">{{ $m->tr('name') }}</p>
                    <p class="text-sm text-muted">{{ $m->tr('role') }}</p>
                </div>
            @endforeach
        </div>
    </div>
</x-site.section>
@endif
