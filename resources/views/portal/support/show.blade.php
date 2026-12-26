@extends('layouts.portal', ['title' => $ticket->subject, 'lead' => $ticket->number.' · '.__('portal.support.categories.'.$ticket->category).(($about = $ticket->license_id ? \App\Models\License::firstWhere('license_id', $ticket->license_id)?->label() ?? $ticket->license_id : null) ? ' · '.$about : '')])
@section('content')
<div class="max-w-3xl">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <span class="pt-badge {{ match ($ticket->status) { 'answered' => 'pt-badge-active', 'open' => 'pt-badge-expiring', default => 'pt-badge-converted' } }}">{{ __('portal.support.statuses.'.$ticket->status) }}</span>
        @if($ticket->status !== 'closed')
            <form method="post" action="{{ route('portal.support.close', $ticket) }}">@csrf<button class="btn btn-ghost btn-sm"><x-site.icon name="check-circle" class="h-4 w-4" />{{ __('portal.support.close') }}</button></form>
        @endif
    </div>

    <ol class="space-y-4">
        @foreach($ticket->messages as $m)
            <li class="pt-card p-5 {{ $m->is_staff ? 'border-l-4 border-l-[var(--gx-primary)]' : '' }}">
                <p class="flex flex-wrap items-center justify-between gap-2 text-sm">
                    <span class="font-semibold">{{ $m->is_staff ? __('portal.support.team') : __('portal.support.you') }}</span>
                    <time class="text-xs text-muted" datetime="{{ $m->created_at?->toIso8601String() }}">{{ bn_digits($m->created_at?->translatedFormat('d M Y, g:i a') ?? '') }}</time>
                </p>
                <div class="mt-3 whitespace-pre-line break-words text-sm leading-7">{{ $m->body }}</div>
                @if($m->attachment)
                    <a href="{{ $m->attachmentUrl() }}" class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-primary hover:underline"><x-site.icon name="paper-clip" class="h-4 w-4" />{{ $m->attachment_name ?: __('portal.support.attachment') }}</a>
                @endif
            </li>
        @endforeach
    </ol>

    <form method="post" action="{{ route('portal.support.reply', $ticket) }}" enctype="multipart/form-data" class="pt-card mt-6 space-y-4 p-5 sm:p-6">@csrf
        <label class="label" for="r-body">{{ __('portal.support.reply') }}</label>
        <textarea id="r-body" name="body" rows="5" required maxlength="8000" class="field">{{ old('body') }}</textarea>
        @error('body')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
        <div>
            <input type="file" name="file" class="block w-full text-sm file:mr-3 file:cursor-pointer file:rounded-full file:border-0 file:bg-ink file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white" accept=".jpg,.jpeg,.png,.webp,.pdf,.txt,.log,.zip" aria-label="{{ __('portal.support.file') }}">
            <p class="mt-1 text-xs text-muted">{{ __('portal.support.file_hint') }}@if($ticket->status === 'closed') {{ __('portal.support.reopen_note') }}@endif</p>
            @error('file')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <button class="btn btn-primary">{{ __('portal.support.reply_send') }}</button>
    </form>
</div>
@endsection
