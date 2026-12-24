@php
    $services = \App\Models\Service::active()->get(['id', 'title', 'division', 'slug']);
    $formId = 'lf-'.\Illuminate\Support\Str::random(5);
@endphp
<form action="{{ route('leads.store') }}" method="post" data-track class="border-t-2 border-ink pt-7" id="{{ $formId }}">
    @csrf
    <input type="hidden" name="source" value="{{ $source ?? 'contact' }}">
    <input type="hidden" name="page_url" value="{{ url()->current() }}">
    <input type="hidden" name="division" value="{{ $division ?? '' }}">
    <div class="hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

    @if(session('lead_sent'))
        <div class="mb-6 rounded-[var(--gx-radius)] border border-primary/30 bg-primary/5 p-4 text-sm text-ink">{{ __('site.form.thanks') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-6 rounded-[var(--gx-radius)] border border-red-300 bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>
    @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <div class="sm:col-span-{{ ($compact ?? false) ? '2' : '1' }}"><label class="label" for="{{ $formId }}-name">{{ __('site.form.name') }}</label><input id="{{ $formId }}-name" name="name" required class="field" value="{{ old('name') }}" autocomplete="name"></div>
        <div class="sm:col-span-{{ ($compact ?? false) ? '2' : '1' }}"><label class="label" for="{{ $formId }}-phone">{{ __('site.form.phone') }}</label><input id="{{ $formId }}-phone" name="phone" required class="field" value="{{ old('phone') }}" autocomplete="tel" inputmode="tel"></div>
        @unless($compact ?? false)
            <div><label class="label" for="{{ $formId }}-email">{{ __('site.form.email') }}</label><input id="{{ $formId }}-email" type="email" name="email" class="field" value="{{ old('email') }}" autocomplete="email"></div>
            <div><label class="label" for="{{ $formId }}-company">{{ __('site.form.company') }}</label><input id="{{ $formId }}-company" name="company" class="field" value="{{ old('company') }}" autocomplete="organization"></div>
            <div><label class="label" for="{{ $formId }}-service">{{ __('site.form.service') }}</label>
                <select id="{{ $formId }}-service" name="service_interest" class="field">
                    <option value="">{{ __('site.form.not_sure') }}</option>
                    @foreach(['studio', 'technology'] as $div)
                        <optgroup label="{{ division_name($div) }}">
                            @foreach($services->where('division', $div) as $s)
                                <option value="{{ $s->tr('title', 'en') }}" @selected(old('service_interest', $service ?? null) === $s->tr('title', 'en') || ($service ?? null) === $s->slug)>{{ $s->tr('title') }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
            <div><label class="label" for="{{ $formId }}-budget">{{ __('site.form.budget') }}</label>
                <select id="{{ $formId }}-budget" name="budget" class="field">
                    <option value="">{{ __('site.form.not_sure') }}</option>
                    @foreach(__('site.form.budgets') as $b)<option @selected(old('budget') === $b)>{{ $b }}</option>@endforeach
                </select>
            </div>
        @endunless
        <div class="sm:col-span-2"><label class="label" for="{{ $formId }}-msg">{{ __('site.form.message') }}</label><textarea id="{{ $formId }}-msg" name="message" rows="4" class="field">{{ old('message', request('service') && (request('demo') || request('opening')) ? __(request('opening') ? 'site.form.opening_message' : 'site.form.demo_message', ['product' => request('service')]) : '') }}</textarea></div>
    </div>
    <button type="submit" data-loading="{{ __('site.form.sending') }}" class="btn btn-primary mt-6 w-full sm:w-auto">{{ ($button ?? null) ?: __('site.form.send') }} <span aria-hidden="true">→</span></button>
</form>
