<x-site.section :d="$d">
    <div class="container-x grid gap-12 lg:grid-cols-[1fr_1.25fr] lg:gap-20">
        <div>
            <x-site.heading :d="$d" :tag="($i ?? 1) === 0 ? 'h1' : 'h2'" />
            <dl class="reveal mt-10 grid gap-6 border-t border-line pt-8">
                <div><dt class="text-[13px] font-medium text-muted">Email</dt><dd class="mt-1.5 text-lg"><a class="link-u" href="mailto:{{ setting('general.email') }}">{{ setting('general.email') }}</a></dd></div>
                <div><dt class="text-[13px] font-medium text-muted">{{ __('site.common.call') }}</dt><dd class="mt-1.5 text-lg"><a class="link-u" href="tel:{{ preg_replace('/[^\d+]/', '', (string) setting('general.phone')) }}">{{ bn_digits(setting('general.phone')) }}</a></dd></div>
                @if($wa = setting('general.whatsapp'))<div><dt class="text-[13px] font-medium text-muted">{{ __('site.common.whatsapp') }}</dt><dd class="mt-1.5 text-lg"><a class="link-u" target="_blank" rel="noopener" href="https://wa.me/{{ preg_replace('/\D/', '', $wa) }}">{{ bn_digits($wa) }}</a></dd></div>@endif
                <div><dt class="text-[13px] font-medium text-muted">Office</dt><dd class="mt-1.5 text-lg">{{ t(setting('general.address')) }}<span class="block text-sm text-muted">{{ t(setting('general.office_hours')) }}</span></dd></div>
            </dl>
            @if(!empty($d['map_embed']))
                <div class="reveal mt-10 overflow-hidden rounded-[10px]"><iframe src="{{ $d['map_embed'] }}" class="h-64 w-full" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Map"></iframe></div>
            @endif
        </div>
        <div class="reveal">
            @include('site.partials.lead-form', ['source' => 'contact', 'division' => $d['division'] ?? null, 'button' => t($d['button_label'] ?? null)])
        </div>
    </div>
</x-site.section>
