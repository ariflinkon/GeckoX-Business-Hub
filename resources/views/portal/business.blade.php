@extends('layouts.portal', ['title' => __('portal.business.title'), 'lead' => __('portal.business.lead')])
@php
    $groups = ['papers' => ['name', 'name_en', 'address', 'address_en', 'phone', 'email', 'website'], 'licences' => ['licence_no', 'hajj_licence_no', 'umrah_licence_no']];
    $optional = fn (string $field) => $field === 'name' ? '' : ' ('.__('portal.business.optional').')';
@endphp
@section('content')
<form method="post" action="{{ route('portal.business.update') }}" enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-2 lg:items-start">@csrf
    <div class="pt-card space-y-5 p-5 sm:p-6">
        <h2 class="font-display text-lg font-semibold">{{ __('portal.business.papers') }}</h2>
        @foreach($groups['papers'] as $field)
            <div><label class="label" for="b-{{ $field }}">{{ __("portal.business.$field").$optional($field) }}</label><input id="b-{{ $field }}" name="{{ $field }}" class="field" maxlength="{{ \App\Models\BusinessProfile::TEXTS[$field] }}" value="{{ old($field, $profile->$field) }}" @if($field === 'name') required @endif @if($field === 'email') type="email" @endif></div>
        @endforeach
    </div>
    <div class="space-y-6">
        <div class="pt-card space-y-5 p-5 sm:p-6">
            <h2 class="font-display text-lg font-semibold">{{ __('portal.business.licences') }}</h2>
            @foreach($groups['licences'] as $field)
                <div><label class="label" for="b-{{ $field }}">{{ __("portal.business.$field").$optional($field) }}</label><input id="b-{{ $field }}" name="{{ $field }}" class="field" maxlength="60" value="{{ old($field, $profile->$field) }}"></div>
            @endforeach
        </div>
        <div class="pt-card space-y-5 p-5 sm:p-6">
            <h2 class="font-display text-lg font-semibold">{{ __('portal.business.pictures') }}</h2>
            @foreach(\App\Models\BusinessProfile::PICTURES as $picture)
                <div>
                    <label class="label" for="b-{{ $picture }}">{{ __("portal.business.$picture") }}</label>
                    @if($profile->{$picture.'_path'})
                        <img src="{{ route('portal.business.picture', $picture) }}?v={{ substr(sha1($profile->{$picture.'_path'}), 0, 8) }}" alt="{{ __("portal.business.$picture") }}" class="mb-3 rounded-xl border border-line bg-white p-3" style="max-height:110px;max-width:100%">
                        <label class="mb-3 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_{{ $picture }}" value="1" class="accent-[var(--gx-primary)]"> {{ __('portal.business.remove') }}</label>
                    @endif
                    <input id="b-{{ $picture }}" type="file" name="{{ $picture }}" class="block w-full text-sm file:mr-3 file:cursor-pointer file:rounded-full file:border-0 file:bg-ink file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white" accept=".png,.jpg,.jpeg">
                    <p class="mt-1 text-xs text-muted">{{ __('portal.business.picture_hint') }}</p>
                </div>
            @endforeach
            <div><label class="label" for="b-signatory">{{ __('portal.business.signatory').$optional('signatory') }}</label><input id="b-signatory" name="signatory" class="field" maxlength="190" value="{{ old('signatory', $profile->signatory) }}"></div>
        </div>
        <button class="btn btn-primary">{{ __('portal.save') }}</button>
    </div>
</form>
@endsection
