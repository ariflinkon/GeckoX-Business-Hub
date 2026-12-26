@php
    use App\Services\OnlineTools;
    $at = ['no_plan' => 1, 'setup' => 2, 'silent' => 2][$state];
    $steps = array_keys(__('tools.setup.steps'));
    $title = __('tools.setup.'.['no_plan' => 'no_plan_title', 'setup' => 'title', 'silent' => 'silent_title'][$state], ['name' => $name]);
    // The company comes first in every tool, already filled in from the account. The rest is what the tool asks for.
    $questions = [['name' => 'company', 'type' => 'text', 'label' => __('tools.setup.company'), 'hint' => __('tools.setup.company_hint'), 'value' => auth()->user()->company, 'max' => 160, 'autocomplete' => 'organization'], ...($fields ?? [])];
@endphp
@extends(app(\App\Services\ToolFace::class)->current() ? 'layouts.product' : 'layouts.portal', ['title' => $title, 'lead' => $state === 'setup' ? __('tools.setup.lead') : null])
@section('content')
<ol class="mb-7 flex max-w-2xl items-start">
    @foreach($steps as $i => $step)
        <li class="relative flex-1 text-center text-sm {{ $i === $at ? 'font-semibold text-ink' : 'text-muted' }}" @if($i === $at) aria-current="step" @endif>
            @if($i > 0)<span class="absolute right-1/2 top-4 h-0.5 w-full {{ $i <= $at ? 'bg-primary' : 'bg-line' }}" aria-hidden="true"></span>@endif
            <span class="relative mx-auto grid h-8 w-8 place-items-center rounded-full font-semibold {{ $i < $at ? 'bg-primary text-primary-ink' : ($i === $at ? 'bg-accent text-ink ring-4 ring-accent/30' : 'border border-line bg-surface') }}">
                @if($i < $at)<x-site.icon name="check" class="h-4 w-4" />@else{{ bn_digits((string) ($i + 1)) }}@endif
            </span>
            <span class="mt-2 block">{{ __('tools.setup.steps.'.$step) }}@if($i < $at)<span class="sr-only"> ({{ __('tools.setup.step_done') }})</span>@endif</span>
        </li>
    @endforeach
</ol>

@if($state === 'setup')
<div class="grid gap-6 lg:grid-cols-[1.7fr_1fr] lg:items-start">
    <form method="post" action="{{ route('tools.setup', $tool) }}" class="pt-card space-y-7 p-5 sm:p-7" data-tool-setup @if($missing) data-missing="{{ $missing }}" @endif>@csrf
        @foreach($questions as $q)
            @php
                $key = 'answers.'.$q['name'];
                $input = 'answers['.$q['name'].']';
                $value = old($key, $q['value'] ?? null);
                $describe = trim((empty($q['hint']) ? '' : "h-{$q['name']} ").($errors->has($key) ? "e-{$q['name']}" : ''));
                $many = $q['type'] === 'choices';
            @endphp
            @if($q['type'] === 'text')
                <div>
                    <label class="label" for="q-{{ $q['name'] }}">{{ $q['label'] }}</label>
                    <input id="q-{{ $q['name'] }}" name="{{ $input }}" class="field" @if(empty($q['optional'])) required @endif maxlength="{{ $q['max'] ?? 200 }}" value="{{ $value }}" @if(!empty($q['autocomplete'])) autocomplete="{{ $q['autocomplete'] }}" @endif @if($describe) aria-describedby="{{ $describe }}" @endif @if($errors->has($key)) aria-invalid="true" @endif>
                    @if(!empty($q['hint']))<p id="h-{{ $q['name'] }}" class="mt-1.5 text-sm text-muted">{{ $q['hint'] }}</p>@endif
                    @error($key)<p id="e-{{ $q['name'] }}" class="mt-1.5 text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                </div>
            @else
                <fieldset @if($many) data-choices @endif @if($describe) aria-describedby="{{ $describe }}" @endif>
                    <legend class="label">{{ $q['label'] }}</legend>
                    @if(!empty($q['hint']))<p id="h-{{ $q['name'] }}" class="-mt-1 mb-2 text-sm text-muted">{{ $q['hint'] }}</p>@endif
                    @error($key)<p id="e-{{ $q['name'] }}" class="mb-2 text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                    @if($many && count($q['options']) > 20)
                        <div class="mb-3 flex flex-wrap items-center gap-2" data-choices-tools hidden>
                            <input type="search" class="field min-w-40 flex-1" placeholder="{{ __('tools.setup.search') }}" aria-label="{{ __('tools.setup.search') }}: {{ $q['label'] }}" data-choices-search>
                            <button type="button" class="btn btn-ghost btn-sm" data-choices-all data-all="{{ __('tools.setup.all') }}" data-none="{{ __('tools.setup.none') }}">{{ __('tools.setup.all') }}</button>
                        </div>
                    @endif
                    <div class="flex flex-wrap gap-2 {{ count($q['options']) > 20 ? 'max-h-64 overflow-y-auto rounded-xl border border-line p-3' : '' }}">
                        @foreach($q['options'] as $option)
                            <label class="pt-choice" data-find="{{ mb_strtolower($option['label'].' '.($option['find'] ?? '')) }}">
                                <input type="{{ $many ? 'checkbox' : 'radio' }}" name="{{ $input.($many ? '[]' : '') }}" value="{{ $option['value'] }}" class="sr-only" @unless($many) required @endunless @checked($many ? in_array($option['value'], (array) $value, true) : $value === $option['value'])>
                                <x-site.icon name="check" class="h-4 w-4" />{{ $option['label'] }}
                            </label>
                        @endforeach
                    </div>
                    @if($many && count($q['options']) > 20)<p class="mt-2 text-sm text-muted" aria-live="polite" data-choices-count data-text="{{ __('tools.setup.chosen') }}" hidden></p>@endif
                </fieldset>
            @endif
        @endforeach
        <div class="flex flex-wrap items-center gap-x-5 gap-y-3 border-t border-line pt-6">
            <button class="btn btn-primary" data-going="{{ __('tools.setup.going') }}">{{ __('tools.setup.go') }} <span aria-hidden="true">→</span></button>
            @if($member)<a href="{{ OnlineTools::url($tool, 'login') }}?as={{ auth()->id() }}" class="text-sm font-semibold text-primary">{{ __('tools.setup.member') }}</a>@endif
        </div>
    </form>
    <aside class="pt-card p-5 sm:p-6">
        <h2 class="font-display text-lg font-semibold">{{ $name }}</h2>
        <dl class="mt-4 space-y-3 text-sm">
            <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('tools.setup.account') }}</dt><dd class="min-w-0 break-words text-right font-medium">{{ auth()->user()->email }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('tools.setup.plan') }}</dt><dd class="text-right font-medium">{{ $access['plan_name'] ?: $access['plan'] }}@if($access['trial']) · {{ __('portal.types.trial') }}@endif</dd></div>
            @if($access['ends_at'])<div class="flex justify-between gap-4"><dt class="text-muted">{{ __('tools.setup.until') }}</dt><dd class="text-right font-medium">{{ bn_digits(\Illuminate\Support\Carbon::createFromTimestamp($access['ends_at'], config('app.timezone'))->translatedFormat('d M Y')) }}</dd></div>@endif
        </dl>
        <p class="mt-5 border-t border-line pt-4 text-sm text-muted">{{ OnlineTools::text($tool, 'in_browser') }}</p>
    </aside>
</div>
@else
<section class="pt-card max-w-2xl p-5 sm:p-7">
    @if($state === 'no_plan')
        <p>{{ __('tools.setup.no_plan_text', ['name' => $name]) }}</p>
        <a href="{{ route('tools.plans', $tool) }}" class="btn btn-primary mt-5">{{ __('tools.setup.no_plan_go') }} <span aria-hidden="true">→</span></a>
        <p class="mt-6 border-t border-line pt-4 text-sm text-muted">{{ __('tools.setup.invited') }}</p>
    @else
        <p>{{ __('tools.setup.silent_text') }}</p>
        <div class="mt-5 flex flex-wrap gap-3">
            <a href="{{ route('tools.start', $tool) }}" class="btn btn-primary">{{ __('tools.setup.again') }}</a>
            <a href="{{ route('portal.support.create') }}" class="btn btn-ghost">{{ __('tools.setup.support') }}</a>
        </div>
    @endif
</section>
@endif
@endsection
