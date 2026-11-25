@php($items = collect($d['items'] ?? [])->map(fn ($i) => t($i['text'] ?? null))->filter())
@if($items->isNotEmpty())
<section class="overflow-hidden border-y border-line py-5 {{ ($d['background'] ?? '') === 'dark' ? 'bg-dark text-paper border-white/10' : '' }}" aria-label="{{ t($d['heading'] ?? null) }}">
    <div class="marquee gap-10 pr-10">
        @foreach([1, 2] as $copy)
            @foreach($items as $it)
                <span class="flex items-center gap-10 whitespace-nowrap font-display text-2xl md:text-3xl font-medium opacity-80" @if($copy === 2) aria-hidden="true" @endif>{{ $it }} <span class="text-primary text-xl">✳</span></span>
            @endforeach
        @endforeach
    </div>
</section>
@endif
