@extends('layouts.portal', ['title' => __('portal.support.title'), 'lead' => __('portal.support.lead')])
@section('content')
    <div class="mb-5 flex justify-end"><a href="{{ route('portal.support.create') }}" class="btn btn-primary"><x-site.icon name="plus" class="h-4 w-4" />{{ __('portal.support.new') }}</a></div>
    @if($tickets->isEmpty())
        <div class="pt-card px-6 py-14 text-center">
            <p class="font-semibold">{{ __('portal.support.empty') }}</p>
            <p class="mx-auto mt-2 max-w-md text-sm text-muted">{{ __('portal.support.empty_lead') }}</p>
        </div>
    @else
        <div class="pt-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="pt-table">
                    <thead><tr><th>{{ __('portal.support.col.request') }}</th><th>{{ __('portal.support.col.status') }}</th><th>{{ __('portal.support.col.updated') }}</th></tr></thead>
                    <tbody>
                    @foreach($tickets as $t)
                        <tr>
                            <td><a href="{{ route('portal.support.show', $t) }}" class="font-semibold hover:underline">{{ $t->subject }}</a><span class="block text-xs text-muted"><span class="font-mono">{{ $t->number }}</span> · {{ __('portal.support.categories.'.$t->category) }}</span></td>
                            <td><span class="pt-badge {{ match ($t->status) { 'answered' => 'pt-badge-active', 'open' => 'pt-badge-expiring', default => 'pt-badge-converted' } }}">{{ __('portal.support.statuses.'.$t->status) }}</span></td>
                            <td class="whitespace-nowrap text-sm text-muted">{{ bn_digits($t->last_reply_at?->diffForHumans() ?? '') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-6">{{ $tickets->links() }}</div>
    @endif
@endsection
