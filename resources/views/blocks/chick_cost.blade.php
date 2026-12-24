{{-- What a kilogram costs. Works in the browser; nothing is sent or kept. Whole paisa and grams, so no sum is off by rounding.
     Plain JavaScript: the public pages load no Alpine, and the page cache keeps what Livewire would add out of them. --}}
@php($start = ['chicks' => '1000', 'chick' => '55', 'dead' => '35', 'bags' => '58', 'bag' => '3250', 'other' => '14000', 'weight' => '1.9', 'price' => '185'])
<x-site.section :d="$d">
    <div class="container-x" data-chick-cost data-bn="{{ app()->getLocale() === 'bn' ? 1 : 0 }}">
        <div class="reveal max-w-2xl">
            <h2 class="font-display text-3xl font-semibold leading-tight text-ink sm:text-4xl">{{ __('farm.title') }}</h2>
            <p class="mt-5 leading-relaxed text-muted">{{ __('farm.text') }}</p>
        </div>
        <div class="reveal mt-10 grid grid-cols-1 gap-10 lg:grid-cols-3">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:col-span-2">
                @foreach($start as $f => $value)
                    <label class="block text-sm font-semibold" for="cc-{{ $f }}">{{ __("farm.$f") }}
                        <input id="cc-{{ $f }}" value="{{ $value }}" inputmode="decimal" autocomplete="off" class="mt-2 w-full rounded-[8px] border border-line bg-paper px-4 py-3 text-ink"></label>
                @endforeach
            </div>
            <div aria-live="polite">
                <dl data-answer hidden>
                    <dt class="text-sm text-muted">{{ __('farm.cost') }}</dt><dd id="cc-cost" class="font-display text-4xl font-semibold tabular-nums"></dd>
                    <dt class="mt-6 text-sm text-muted">{{ __('farm.fcr') }}</dt><dd class="font-display text-2xl font-semibold tabular-nums"><span id="cc-fcr"></span> {{ __('farm.kg') }}</dd>
                    <dt class="mt-6 text-sm text-muted"><span data-profit>{{ __('farm.profit') }}</span><span data-loss hidden>{{ __('farm.loss') }}</span></dt><dd id="cc-left" class="font-display text-2xl font-semibold tabular-nums"></dd>
                </dl>
                <p data-wrong hidden class="text-sm text-muted">{{ __('farm.wrong') }}</p>
                <p class="mt-6 text-sm text-muted">{{ __('farm.note') }}</p>
            </div>
        </div>
    </div>
    <script>
    (() => {
        const box = document.currentScript.parentElement.querySelector('[data-chick-cost]');
        const bn = box.dataset.bn === '1', el = (s) => box.querySelector(s);
        const digits = (t) => bn ? t.replace(/\d/g, (d) => '০১২৩৪৫৬৭৮৯'[d]) : t;
        const money = (p) => digits('৳' + (Math.abs(p) / 100).toLocaleString('en-IN', { minimumFractionDigits: p % 100 ? 2 : 0, maximumFractionDigits: 2 }));
        const n = (id) => {
            const t = el('#cc-' + id).value.replace(/[০-৯]/g, (d) => '০১২৩৪৫৬৭৮৯'.indexOf(d)).replace(/,/g, '').trim();
            return t === '' ? 0 : /^\d+(\.\d{1,3})?$/.test(t) ? Number(t) : NaN;
        };
        const work = () => {
            const [chicks, chick, dead, bags, bag, other, weight, price] = ['chicks', 'chick', 'dead', 'bags', 'bag', 'other', 'weight', 'price'].map(n);
            const grams = Math.round((chicks - dead) * weight * 1000), spent = Math.round((chicks * chick + bags * bag + other) * 100);
            const ok = [chicks, chick, dead, bags, bag, other, weight, price].every((v) => !isNaN(v)) && grams > 0 && bags > 0 && price > 0;
            el('[data-answer]').hidden = !ok;
            el('[data-wrong]').hidden = ok;
            if (!ok) return;
            const left = Math.round(grams * price / 10) - spent;
            el('#cc-cost').textContent = money(Math.round(spent * 1000 / grams));
            el('#cc-fcr').textContent = digits((bags * 50000 / grams).toFixed(2));
            el('#cc-left').textContent = money(left);
            el('[data-profit]').hidden = left < 0;
            el('[data-loss]').hidden = left >= 0;
        };
        box.addEventListener('input', work);
        work();
    })();
    </script>
</x-site.section>
