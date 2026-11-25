<x-site.section :d="$d" pad="py-14 md:py-20">
    <div class="container-x">
        <div class="{{ ($d['width'] ?? 'narrow') === 'wide' ? 'max-w-5xl' : 'max-w-3xl' }} {{ ($d['align'] ?? '') === 'center' ? 'mx-auto' : '' }}">
            <x-site.heading :d="$d" />
            <div class="prose-gx {{ t($d['heading'] ?? null) ? 'mt-8' : '' }}">{!! t($d['content'] ?? null) !!}</div>
        </div>
    </div>
</x-site.section>
