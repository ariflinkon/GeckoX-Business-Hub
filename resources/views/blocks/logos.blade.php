{{-- Client logos: Admin → Clients (add, edit, drag to reorder). Shown in one quiet row, no boxes. --}}
@php($clients = \App\Models\Client::active()->get())
@if($clients->isNotEmpty())
<x-site.section :d="$d" pad="pb-6 md:pb-10">
    <div class="container-x">
        <div class="reveal border-y border-line py-10">
            @if($h = t($d['heading'] ?? null))<p class="text-[15px] font-medium text-muted">{{ $h }}</p>@endif
            <ul class="mt-7 grid grid-cols-2 items-center gap-x-10 gap-y-7 sm:grid-cols-3 lg:grid-cols-6">
                @foreach($clients as $c)
                    <li class="flex items-center">
                        @php($tag = $c->url ? 'a' : 'span')
                        <{{ $tag }} @if($c->url) href="{{ $c->url }}" target="_blank" rel="noopener nofollow" @endif class="block" title="{{ $c->name }}">
                            @if($c->logo)
                                <img src="{{ media($c->logo) }}" alt="{{ $c->name }}" class="client-logo max-h-9 w-auto max-w-[140px] object-contain" loading="lazy">
                            @else
                                <span class="font-display text-[1.15rem] font-bold leading-tight tracking-tight text-ink/40 transition hover:text-ink/70" style="letter-spacing:-.03em">{{ $c->name }}</span>
                            @endif
                        </{{ $tag }}>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</x-site.section>
@endif
