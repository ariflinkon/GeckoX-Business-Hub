@php($clients = \App\Models\Client::active()->get())
@if($clients->isNotEmpty())
<x-site.section :d="$d" pad="py-12 md:py-16">
    <div class="container-x">
        @if($h = t($d['heading'] ?? null))<p class="text-center text-sm text-muted reveal">{{ $h }}</p>@endif
        <div class="mt-8 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 items-center gap-px overflow-hidden rounded-[var(--gx-radius)] border border-line bg-line">
            @foreach($clients as $c)
                <div class="flex h-24 items-center justify-center bg-paper px-6">
                    @if($c->logo)
                        <img src="{{ media($c->logo) }}" alt="{{ $c->name }}" class="max-h-9 w-auto opacity-70 grayscale transition hover:opacity-100 hover:grayscale-0" loading="lazy">
                    @else
                        <span class="font-display text-lg font-semibold text-ink/60">{{ $c->name }}</span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</x-site.section>
@endif
