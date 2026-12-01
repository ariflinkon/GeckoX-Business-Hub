@extends('layouts.portal', ['title' => __('portal.nav.orders'), 'lead' => __('portal.orders_lead')])
@section('content')
    @if($orders->isEmpty())
        <div class="pt-card px-6 py-14 text-center"><p class="font-semibold">{{ __('portal.no_orders') }}</p><a href="{{ route('products.index') }}" class="btn btn-primary mt-5">{{ __('portal.nav.shop') }}</a></div>
    @else
        @include('portal._orders-table', ['orders' => $orders])
        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
@endsection
