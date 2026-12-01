{{-- A promise strip: one icon, one line, one sentence. --}}
@if($title = t($d['title'] ?? null))
<x-site.section :d="$d" pad="py-10 md:py-14">
    <div class="container-x">
        <div class="reveal flex flex-col gap-5 border-y border-line py-8 sm:flex-row sm:items-center sm:gap-7">
            <span class="grid h-14 w-14 shrink-0 place-items-center rounded-full bg-spark text-dark"><x-site.icon :name="$d['icon'] ?? 'shield-check'" class="h-6 w-6" /></span>
            <div>
                <p class="font-display text-xl font-semibold text-ink md:text-2xl" style="letter-spacing:-.02em">{{ $title }}</p>
                @if($text = t($d['text'] ?? null))<p class="mt-1.5 max-w-3xl text-muted">{{ $text }}</p>@endif
            </div>
        </div>
    </div>
</x-site.section>
@endif
