@extends('layouts.portal', ['title' => __('portal.support.new'), 'lead' => __('portal.support.lead')])
@section('content')
<form method="post" action="{{ route('portal.support.store') }}" enctype="multipart/form-data" class="pt-card max-w-3xl space-y-5 p-5 sm:p-6">@csrf
    <div>
        <label class="label" for="s-subject">{{ __('portal.support.subject') }}</label>
        <input id="s-subject" name="subject" required maxlength="160" class="field" value="{{ old('subject') }}" placeholder="{{ __('portal.support.subject_hint') }}">
        @error('subject')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label class="label" for="s-cat">{{ __('portal.support.category') }}</label>
            <select id="s-cat" name="category" class="field">
                @foreach(__('portal.support.categories') as $k => $v)<option value="{{ $k }}" @selected(old('category', $selected ? 'license' : 'technical') === $k)>{{ $v }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="label" for="s-lic">{{ __('portal.support.license') }}</label>
            <select id="s-lic" name="license_id" class="field">
                <option value="">{{ __('portal.support.no_license') }}</option>
                @foreach($licenses as $l)<option value="{{ $l->license_id }}" @selected(old('license_id', $selected) === $l->license_id)>{{ $l->product_name ?: $l->product_code }} · {{ $l->license_id }}</option>@endforeach
            </select>
            @error('license_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>
    <div>
        <label class="label" for="s-body">{{ __('portal.support.body') }}</label>
        <textarea id="s-body" name="body" rows="7" required maxlength="8000" class="field" placeholder="{{ __('portal.support.body_hint') }}">{{ old('body') }}</textarea>
        @error('body')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="s-file">{{ __('portal.support.file') }}</label>
        <input id="s-file" type="file" name="file" class="block w-full text-sm file:mr-3 file:cursor-pointer file:rounded-full file:border-0 file:bg-ink file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white" accept=".jpg,.jpeg,.png,.webp,.pdf,.txt,.log,.zip">
        <p class="mt-1 text-xs text-muted">{{ __('portal.support.file_hint') }}</p>
        @error('file')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <button class="btn btn-primary">{{ __('portal.support.send') }}</button>
</form>
@endsection
