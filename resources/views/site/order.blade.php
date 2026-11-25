@extends('layouts.site', ['title' => __('site.order.title', ['number' => $order->number]), 'noindex' => true])
@section('content')
@php
    $paid = $order->isPaid();
    $state = $paid ? 'paid' : ($order->payment_method === 'manual' && $order->payment_status === 'pending' ? 'manual_pending' : $order->payment_status);
    $tone = $paid ? 'bg-primary text-primary-ink' : (in_array($state, ['failed', 'cancelled']) ? 'bg-red-600 text-white' : 'bg-accent text-ink');
@endphp
<section class="py-14 md:py-20">
    <div class="container-x max-w-3xl">
        <div class="card overflow-hidden">
            <div class="{{ $tone }} px-6 py-8 md:px-10">
                <p class="font-mono text-sm opacity-75">{{ $order->number }}</p>
                <h1 class="mt-2 font-display text-3xl md:text-4xl font-semibold">{{ __('site.order.'.($state === 'manual_pending' ? 'manual_title' : $state)) }}</h1>
            </div>
            <div class="p-6 md:p-10">
                @if($paid)
                    @if($order->license_key)
                        <p class="text-sm font-semibold">{{ __('site.order.license_key') }}</p>
                        <div class="mt-2 flex items-center gap-3 rounded-[var(--gx-radius)] border-2 border-dashed border-primary/40 bg-primary/5 p-4">
                            <code class="flex-1 break-all font-mono text-lg">{{ $order->license_key }}</code>
                            <button type="button" class="btn btn-dark btn-sm" data-copy="{{ $order->license_key }}" data-copied="{{ __('site.order.copied') }}">{{ __('site.order.copy') }}</button>
                        </div>
                        @if(! $order->license_expires_at && $order->plan && $order->plan->durationDays())
                            <p class="mt-3 text-sm text-muted">{{ __('site.order.term_from_activation', ['period' => mb_strtolower(__('site.period_name.'.$order->plan->billing_period))]) }}</p>
                        @endif
                    @elseif($order->license_ref && $order->is_renewal)
                        <p class="rounded-[var(--gx-radius)] border border-line bg-paper p-4">{{ $order->notes ?: __('site.order.paid') }}</p>
                    @elseif($order->plan?->requires_license)
                        <p class="rounded-[var(--gx-radius)] border border-line bg-paper p-4">{{ __('site.order.license_pending') }}</p>
                    @endif
                @elseif($state === 'manual_pending')
                    <p class="text-muted">{{ __('site.order.manual_pending') }}</p>
                @elseif(in_array($state, ['failed', 'cancelled']))
                    <a href="{{ route('checkout.show', $order->plan_id) }}" class="btn btn-primary">{{ __('site.order.try_again') }}</a>
                @else
                    <p class="text-muted">{{ __('site.order.pending') }}</p>
                @endif

                <dl class="mt-8 grid gap-4 border-t border-line pt-6 sm:grid-cols-2 text-[15px]">
                    <div><dt class="text-muted text-sm">{{ __('site.order.number') }}</dt><dd class="font-semibold">{{ $order->number }}</dd></div>
                    <div><dt class="text-muted text-sm">{{ __('site.order.amount') }}</dt><dd class="font-semibold">{{ money($order->amount, $order->currency) }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-muted text-sm">{{ __('site.pages.products') }}</dt><dd class="font-semibold">{{ $order->plan?->product?->tr('name') ?? $order->item_name }} · {{ $order->plan?->tr('name') }}</dd></div>
                    @if($order->license_expires_at)<div><dt class="text-muted text-sm">{{ __('site.order.valid_until') }}</dt><dd class="font-semibold">{{ bn_digits($order->license_expires_at->translatedFormat('d M Y')) }}</dd></div>@endif
                    @if((float) $order->discount > 0)<div><dt class="text-muted text-sm">{{ __('site.order.discount') }}</dt><dd class="font-semibold">−{{ money($order->discount) }} ({{ $order->coupon_code }})</dd></div>@endif
                    @if((float) $order->balance_due > 0)<div><dt class="text-muted text-sm">{{ __('site.order.balance_due') }}</dt><dd class="font-semibold">{{ money($order->balance_due) }}</dd></div>@endif
                    <div><dt class="text-muted text-sm">{{ __('site.order.status') }}</dt><dd class="font-semibold">{{ __('site.order.statuses.'.$order->payment_status) }}</dd></div>
                </dl>
                <div class="mt-8 flex flex-wrap gap-3">
                    @auth<a href="{{ route('account.dashboard') }}" class="btn btn-dark">{{ __('site.order.manage') }}</a>@endauth
                    @if($order->plan?->product?->docs_url)<a href="{{ $order->plan->product->docs_url }}" class="btn btn-ghost" target="_blank" rel="noopener">{{ __('site.common.docs') }} ↗</a>@endif
                    @if($paid)<a href="{{ $order->invoiceUrl() }}" class="btn btn-ghost" target="_blank">{{ __('site.order.invoice') }}</a>@endif
                    <a href="{{ url('/contact') }}" class="btn btn-ghost">{{ __('site.common.contact_us') }}</a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
