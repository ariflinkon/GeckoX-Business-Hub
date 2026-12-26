@extends('layouts.site', ['title' => __('site.order.title', ['number' => $order->number]), 'noindex' => true])
@section('content')
@php
    $product = $order->plan?->product;
    $subscription = (bool) $product?->isSubscription();
    $paid = $order->isPaid();
    $state = $paid ? 'paid' : ($order->payment_method === 'manual' && $order->payment_status === 'pending' ? 'manual_pending' : $order->payment_status);
    $dot = $paid ? 'bg-primary' : (in_array($state, ['failed', 'cancelled']) ? 'bg-red-600' : 'bg-accent ring-1 ring-ink/25');
@endphp
<section class="py-14 md:py-20">
    <div class="container-x max-w-3xl">
        <div class="reveal">
            <div class="border-b-2 border-ink pb-8">
                <p class="flex items-center gap-2.5 text-sm font-semibold text-muted"><span class="h-2.5 w-2.5 rounded-full {{ $dot }}"></span>{{ $order->number }}</p>
                <h1 class="mt-4 font-display text-[2.4rem] font-semibold leading-[1.04] text-ink md:text-[3.2rem]" style="letter-spacing:-.04em">{{ __('site.order.'.($state === 'manual_pending' ? 'manual_title' : $state)) }}</h1>
            </div>
            <div class="pt-8">
                @if($order->quote)
                    <p class="mb-6"><a class="font-semibold text-primary underline-offset-4 hover:underline" href="{{ $order->quote->url() }}">← {{ __('site.quote.back') }} {{ $order->quote->number }}</a></p>
                @endif
                @if($paid)
                    @if($toolCode = \App\Services\OnlineTools::is($order->plan?->product?->license_product_code) && $order->license_ref ? $order->plan->product->license_product_code : null)
                        {{-- An online tool: nothing to install and no key to type in. --}}
                        <p class="text-muted">{{ \App\Services\OnlineTools::text($toolCode, 'in_browser') }}</p>
                        <a href="{{ \App\Services\OnlineTools::openUrl($toolCode) }}" class="btn btn-dark mt-5">{{ \App\Services\OnlineTools::text($toolCode, 'open_tool') }} <span class="gx-arrow" aria-hidden="true">→</span></a>
                        @if(\App\Services\OnlineTools::video($toolCode))
                            <p class="mb-3 mt-8 font-semibold">{{ \App\Services\OnlineTools::text($toolCode, 'video_title') }}</p>
                            @include('site.partials.tool-video', ['tool' => $toolCode])
                        @endif
                    @elseif($order->license_key)
                        <p class="text-sm font-semibold">{{ __($subscription ? 'portal.activation_key' : 'site.order.license_key') }}</p>
                        <div class="mt-2 flex items-center gap-3 rounded-[10px] bg-surface p-4 md:p-5">
                            <code class="flex-1 break-all font-mono text-lg">{{ $order->license_key }}</code>
                            <button type="button" class="btn btn-dark btn-sm" data-copy="{{ $order->license_key }}" data-copied="{{ __('site.order.copied') }}">{{ __('site.order.copy') }}</button>
                        </div>
                        @if(! $order->license_expires_at && $order->plan && $order->plan->durationDays())
                            <p class="mt-3 text-sm text-muted">{{ __('site.order.term_from_activation', ['period' => mb_strtolower(__('site.period_name.'.$order->plan->billing_period))]) }}</p>
                        @endif
                    @elseif($order->license_ref && $order->is_renewal)
                        <p class="rounded-[10px] bg-surface p-4">{{ $order->notes ?: __('site.order.paid') }}</p>
                    @elseif($order->plan?->requires_license)
                        <p class="rounded-[10px] bg-surface p-4">{{ \App\Support\Wording::for($subscription, __('site.order.license_pending')) }}</p>
                    @endif
                @elseif($state === 'manual_pending')
                    <p class="text-muted">{{ __('site.order.manual_pending') }}</p>
                @elseif(in_array($state, ['failed', 'cancelled']))
                    @if($order->cancel_reason)<p class="mb-4 text-muted">{{ __('site.order.closed_reason.'.$order->cancel_reason) }}</p>@endif
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ $order->reorderUrl() }}" class="btn btn-dark">{{ __('site.order.try_again') }}</a>
                    </div>
                @else
                    {{-- Unpaid online order: never a dead end, the customer can pay it or start again with every payment option. --}}
                    <p class="text-muted">{{ __('site.order.pending') }}</p>
                    @if($order->canBePaidOnline() && ! $order->quote_id)
                        <div class="mt-5 flex flex-wrap gap-3">
                            <a href="{{ $order->reorderUrl() }}" class="btn btn-dark">{{ __('site.order.order_again') }}</a>
                        </div>
                    @endif
                @endif

                <dl class="mt-8 grid gap-4 border-t border-line pt-6 sm:grid-cols-2 text-sm">
                    <div><dt class="text-muted text-sm">{{ __('site.order.number') }}</dt><dd class="font-semibold">{{ $order->number }}</dd></div>
                    <div><dt class="text-muted text-sm">{{ __('site.order.amount') }}</dt><dd class="font-semibold">{{ money($order->shown(), $order->shownCurrency()) }}@if($order->shownInOtherCurrency())<span class="block text-xs font-normal text-muted">{{ __('site.order.shown_as', ['shown' => money($order->shown(), $order->shownCurrency()), 'bdt' => money($order->amount)]) }}</span>@endif</dd></div>
                    <div class="sm:col-span-2"><dt class="text-muted text-sm">{{ __('site.pages.products') }}</dt><dd class="font-semibold">@if($order->plan){{ $order->plan->product?->tr('name') ?? $order->item_name }} · {{ $order->plan->tr('name') }}@else{{ $order->item_name }}@endif</dd></div>
                    @if($order->license_expires_at)<div><dt class="text-muted text-sm">{{ __('site.order.valid_until') }}</dt><dd class="font-semibold">{{ bn_digits($order->license_expires_at->translatedFormat('d M Y')) }}</dd></div>@endif
                    @if((float) $order->discount > 0)<div><dt class="text-muted text-sm">{{ __('site.order.discount') }}</dt><dd class="font-semibold">−{{ money($order->shown('discount'), $order->shownCurrency()) }} ({{ $order->coupon_code }})</dd></div>@endif
                    @if((float) $order->balance_due > 0)<div><dt class="text-muted text-sm">{{ __('site.order.balance_due') }}</dt><dd class="font-semibold">{{ money($order->balance_due) }}</dd></div>@endif
                    <div><dt class="text-muted text-sm">{{ __('site.order.status') }}</dt><dd class="font-semibold">{{ __('site.order.statuses.'.$order->payment_status) }}</dd></div>
                </dl>
                <div class="mt-8 flex flex-wrap gap-3">
                    @auth<a href="{{ route('account.dashboard') }}" class="btn btn-dark">{{ $product?->sellsLicense() ? \App\Support\Wording::for($subscription, __('site.order.manage')) : __('portal.nav.my_account') }}</a>@endauth
                    @if($order->plan?->product?->docs_url)<a href="{{ $order->plan->product->docs_url }}" class="btn btn-ghost" target="_blank" rel="noopener">{{ __('site.common.docs') }} ↗</a>@endif
                    @if($paid)<a href="{{ $order->invoiceUrl() }}" class="btn btn-ghost" target="_blank">{{ __('site.order.invoice') }}</a>@endif
                    <a href="{{ url('/contact') }}" class="btn btn-ghost">{{ __('site.common.contact_us') }}</a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
