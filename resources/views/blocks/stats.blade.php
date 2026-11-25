@php($items = collect($d['items'] ?? []))
@if($items->isNotEmpty())
<x-site.section :d="$d" pad="py-14 md:py-20">
    <div class="container-x">
        <x-site.heading :d="$d" class="mb-10" />
        <dl class="grid grid-cols-2 lg:grid-cols-{{ min(4, $items->count()) }} border-t {{ in_array($d['background'] ?? '', ['dark','primary']) ? 'border-white/15' : 'border-line' }}">
            @foreach($items as $i => $it)
                <div class="reveal border-b {{ in_array($d['background'] ?? '', ['dark','primary']) ? 'border-white/15' : 'border-line' }} py-7 pr-6 {{ $i % 2 === 0 ? '' : 'pl-6 lg:pl-0' }} lg:border-b-0 lg:pr-8">
                    <dt class="order-2 mt-2 text-[15px] leading-snug opacity-70">{{ t($it['label'] ?? null) }}</dt>
                    <dd class="font-display text-4xl md:text-5xl font-semibold tracking-tight" style="letter-spacing:-.03em">{{ bn_digits(t($it['value'] ?? null)) }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
</x-site.section>
@endif
