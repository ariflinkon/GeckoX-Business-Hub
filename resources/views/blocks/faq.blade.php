@php
    $items = collect($d['items'] ?? [])->map(fn ($i) => ['q' => t($i['question'] ?? null), 'a' => t($i['answer'] ?? null)])->filter(fn ($i) => $i['q']);
    if ($items->isEmpty()) {
        $q = \App\Models\Faq::active();
        if (!empty($d['group']) && $d['group'] !== 'all') $q->where('group', $d['group']);
        $items = $q->get()->map(fn ($f) => ['q' => $f->tr('question'), 'a' => $f->tr('answer')]);
    }
@endphp
@if($items->isNotEmpty())
<x-site.section :d="$d">
    <div class="container-x grid gap-12 lg:grid-cols-[1fr_1.6fr]">
        <x-site.heading :d="$d" />
        <div class="border-t-2 border-ink reveal">
            @foreach($items as $f)
                <details class="group border-b border-line py-6 [&_summary::-webkit-details-marker]:hidden">
                    <summary class="flex cursor-pointer list-none items-start justify-between gap-6 text-lg font-semibold text-ink">
                        {{ $f['q'] }}
                        <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-full border border-ink/15 text-ink transition duration-300 group-hover:border-ink group-open:rotate-45 group-open:border-ink group-open:bg-ink group-open:text-paper" aria-hidden="true"><svg viewBox="0 0 16 16" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M8 3v10M3 8h10"/></svg></span>
                    </summary>
                    <div class="prose-gx mt-3 pr-12 text-muted !text-base">{!! nl2br(e(strip_tags($f['a']))) !!}</div>
                </details>
            @endforeach
        </div>
    </div>
</x-site.section>
@push('head')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $items->map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags($f['a'])]])->values()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush
@endif
