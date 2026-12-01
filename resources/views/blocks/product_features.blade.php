{{-- This product's features (Admin → Products → Features & FAQ), as open columns. --}}
@if(!empty($product?->features))
<x-site.section :d="$d">
    <div class="container-x">
        <x-site.heading :d="$d + ['eyebrow' => ['en' => __('site.pages.features', [], 'en'), 'bn' => __('site.pages.features', [], 'bn')], 'heading' => ['en' => 'What it does', 'bn' => 'যা যা করে']]" />
        <div class="mt-12 grid gap-x-10 gap-y-2 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($product->features as $f)
                <div class="reveal border-t border-line pb-6 pt-6" style="--d:{{ ($loop->index % 3) * 80 }}ms">
                    <x-site.icon :name="$f['icon'] ?? 'check-circle'" class="h-6 w-6 text-primary" />
                    <h3 class="mt-5 font-display text-lg font-semibold text-ink">{{ t($f['title'] ?? null) }}</h3>
                    <p class="mt-2 text-[15px] leading-relaxed text-muted">{{ t($f['text'] ?? null) }}</p>
                </div>
            @endforeach
        </div>
    </div>
</x-site.section>
@endif
