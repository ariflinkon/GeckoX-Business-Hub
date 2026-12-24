{{-- What one test leaves. Works in the browser; nothing is sent or kept. Whole poisha, so no sum is off by rounding. --}}
<x-site.section :d="$d">
    <div class="container-x" x-data="{
        kit: '8500', tests: '100', lost: '12', other: '15', price: '300', share: '20',
        n(v) { const t = String(v).replace(/[০-৯]/g, d => '০১২৩৪৫৬৭৮৯'.indexOf(d)).replace(/,/g, '').trim(); return /^\d+(\.\d{1,2})?$/.test(t) ? Number(t) : (t === '' ? 0 : NaN) },
        get ok() { return [this.kit, this.tests, this.lost, this.other, this.price, this.share].every(v => ! isNaN(this.n(v))) && this.n(this.kit) > 0 && this.n(this.price) > 0 && this.n(this.tests) > this.n(this.lost) && this.n(this.share) <= 100 },
        get cost() { return Math.round(this.n(this.kit) * 100 / (this.n(this.tests) - this.n(this.lost)) + this.n(this.other) * 100) },
        get left() { return Math.round(this.n(this.price) * (100 - this.n(this.share))) - this.cost },
        show(p) { const t = '৳' + (Math.abs(p) / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); return @js(app()->getLocale() === 'bn') ? t.replace(/\d/g, d => '০১২৩৪৫৬৭৮৯'[d]) : t },
    }">
        <div class="reveal max-w-2xl">
            <h2 class="font-display text-3xl font-semibold leading-tight text-ink sm:text-4xl">{{ __('diagnostic.title') }}</h2>
            <p class="mt-5 leading-relaxed text-muted">{{ __('diagnostic.text') }}</p>
        </div>
        <div class="reveal mt-10 grid grid-cols-1 gap-10 lg:grid-cols-3">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:col-span-2">
                @foreach(['kit', 'tests', 'lost', 'other', 'price', 'share'] as $f)
                    <label class="block text-sm font-semibold" for="tp-{{ $f }}">{{ __("diagnostic.$f") }}
                        <input id="tp-{{ $f }}" x-model="{{ $f }}" inputmode="decimal" autocomplete="off" class="mt-2 w-full rounded-[8px] border border-line bg-paper px-4 py-3 text-ink"></label>
                @endforeach
            </div>
            <div aria-live="polite">
                <template x-if="ok"><dl>
                    <dt class="text-sm text-muted">{{ __('diagnostic.cost') }}</dt><dd class="font-display text-2xl font-semibold tabular-nums" x-text="show(cost)"></dd>
                    <dt class="mt-6 text-sm text-muted" x-text="left < 0 ? @js(__('diagnostic.loss')) : @js(__('diagnostic.profit'))"></dt><dd class="font-display text-4xl font-semibold tabular-nums" x-text="show(left)"></dd>
                </dl></template>
                <p x-show="! ok" x-cloak class="text-sm text-muted">{{ __('diagnostic.wrong') }}</p>
                <p class="mt-6 text-sm text-muted">{{ __('diagnostic.note') }}</p>
            </div>
        </div>
    </div>
</x-site.section>
