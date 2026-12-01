@extends('layouts.site', ['title' => __('site.quote.number', ['number' => $quote->number]), 'noindex' => true, 'layout' => 'landing'])
@push('head')
<style>@media print{body>:not(main){display:none!important}.no-print{display:none!important}.q-doc{box-shadow:none!important;padding:0!important}main{padding:0!important}}</style>
@endpush
@section('content')
@php
    $status = $quote->status;
    $next = $quote->status === 'accepted' ? $quote->nextPayment() : 0;
    $paid = $quote->paid();
    $manual = collect(setting('payment.manual_methods', []));
    $dot = match ($status) { 'accepted' => 'bg-primary', 'declined', 'expired' => 'bg-red-600', default => 'bg-accent ring-1 ring-ink/25' };
@endphp
<section class="py-10 md:py-16">
    <div class="container-x max-w-4xl">
        <article class="q-doc rounded-[28px] bg-white p-6 shadow-[0_1px_3px_rgb(0_0_0/.06)] md:p-12 dark:bg-white/[.03]">
            <header class="border-b-2 border-ink pb-8">
                <p class="flex items-center gap-2.5 text-sm font-semibold text-muted"><span class="h-2.5 w-2.5 rounded-full {{ $dot }}"></span>{{ __('site.quote.statuses.'.$status) }}</p>
                <h1 class="mt-4 font-display text-[2rem] font-semibold leading-[1.08] text-ink md:text-[2.6rem]" style="letter-spacing:-.035em">{{ $quote->title }}</h1>
                <p class="mt-4 flex flex-wrap gap-x-6 gap-y-1 text-sm text-muted">
                    <span class="font-semibold text-ink">{{ __('site.quote.number', ['number' => $quote->number]) }}</span>
                    <span>{{ bn_digits(($quote->sent_at ?? $quote->created_at)->translatedFormat('d M Y')) }}</span>
                    @if($quote->valid_until)<span>{{ __('site.quote.valid_until') }}: {{ bn_digits($quote->valid_until->translatedFormat('d M Y')) }}</span>@endif
                </p>
            </header>

            <div class="grid gap-8 py-8 text-sm leading-6 sm:grid-cols-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('site.quote.prepared_for') }}</p>
                    <p class="mt-2 text-base font-semibold text-ink">{{ $quote->customer_name }}</p>
                    @if($quote->company)<p>{{ $quote->company }}</p>@endif
                    @if($quote->address)<p class="text-muted">{!! nl2br(e($quote->address)) !!}</p>@endif
                    <p class="text-muted">{{ collect([$quote->email, $quote->phone])->filter()->implode(' · ') }}</p>
                </div>
                <div class="sm:text-right">
                    <p class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('site.quote.from') }}</p>
                    <p class="mt-2 text-base font-semibold text-ink">{{ t(setting('general.site_name')) ?: 'GeckoX' }}</p>
                    <p class="text-muted">{{ t(setting('general.address')) }}</p>
                    <p class="text-muted">{{ collect([setting('general.email'), setting('general.phone')])->filter()->implode(' · ') }}</p>
                    @if($r = setting('general.company_reg'))<p class="text-muted">{{ __('site.invoice.reg') }}: {{ $r }}</p>@endif
                </div>
            </div>

            @if($quote->intro)<div class="max-w-none whitespace-pre-line pb-8 text-[15px] leading-7 text-ink">{{ $quote->intro }}</div>@endif

            <div class="overflow-x-auto">
                <table class="w-full min-w-[520px] text-left text-[15px]">
                    <thead>
                        <tr class="border-b border-line text-xs uppercase tracking-wider text-muted">
                            <th class="py-3 pr-4 font-semibold">{{ __('site.quote.item') }}</th>
                            <th class="w-16 py-3 pr-4 text-right font-semibold">{{ __('site.quote.qty') }}</th>
                            <th class="w-32 py-3 pr-4 text-right font-semibold">{{ __('site.quote.price') }}</th>
                            <th class="w-32 py-3 text-right font-semibold">{{ __('site.quote.amount') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($quote->items ?? [] as $item)
                            <tr class="border-b border-line align-top">
                                <td class="py-4 pr-4"><span class="font-semibold text-ink">{{ $item['description'] ?? '' }}</span>@if(! empty($item['details']))<span class="mt-1 block whitespace-pre-line text-sm text-muted">{{ $item['details'] }}</span>@endif</td>
                                <td class="py-4 pr-4 text-right tabular-nums">{{ bn_digits(rtrim(rtrim(number_format((float) ($item['qty'] ?? 1), 2), '0'), '.')) }}</td>
                                <td class="py-4 pr-4 text-right tabular-nums">{{ money($item['price'] ?? 0) }}</td>
                                <td class="py-4 text-right font-semibold tabular-nums">{{ money((float) ($item['qty'] ?? 1) * (float) ($item['price'] ?? 0)) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="ml-auto mt-6 max-w-sm text-[15px]">
                <div class="flex justify-between py-1.5"><span class="text-muted">{{ __('site.quote.subtotal') }}</span><span class="tabular-nums">{{ money($quote->subtotal) }}</span></div>
                @if((float) $quote->discount > 0)<div class="flex justify-between py-1.5"><span class="text-muted">{{ __('site.quote.discount') }}</span><span class="tabular-nums">−{{ money($quote->discount) }}</span></div>@endif
                @if((float) $quote->tax > 0)<div class="flex justify-between py-1.5"><span class="text-muted">{{ __('site.quote.vat', ['rate' => bn_digits(rtrim(rtrim((string) $quote->tax_percent, '0'), '.'))]) }}</span><span class="tabular-nums">{{ money($quote->tax) }}</span></div>@endif
                <div class="mt-2 flex justify-between border-t-2 border-ink pt-3 text-lg font-semibold text-ink"><span>{{ __('site.quote.total') }}</span><span class="tabular-nums">{{ money($quote->total) }}</span></div>
                @if($quote->deposit_percent && $quote->deposit_percent < 100)<p class="mt-3 text-sm text-muted">{{ __('site.quote.deposit', ['percent' => bn_digits((string) $quote->deposit_percent)]) }}</p>@endif
                @if($paid > 0)<div class="mt-3 flex justify-between text-sm"><span class="text-muted">{{ __('site.quote.paid_so_far') }}</span><span class="font-semibold tabular-nums">{{ money($paid) }}</span></div>@endif
            </div>

            @if($quote->terms)
                <div class="mt-10 border-t border-line pt-6">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('site.quote.terms') }}</h2>
                    <div class="mt-3 whitespace-pre-line text-sm leading-6 text-ink">{{ $quote->terms }}</div>
                </div>
            @endif
        </article>

        <div class="no-print mt-8 grid gap-6">
            @if($quote->isOpen())
                <div class="rounded-[24px] bg-surface p-6 md:p-8" x-data="{ no: false }">
                    <form method="post" action="{{ route('quotes.accept', $quote->token) }}" class="flex flex-wrap items-center gap-4">
                        @csrf
                        <button class="btn btn-dark !rounded-full">{{ __('site.quote.accept') }}</button>
                        <button type="button" class="text-sm font-semibold text-muted underline-offset-4 hover:underline" x-on:click="no = ! no">{{ __('site.quote.decline') }}</button>
                        <p class="w-full text-sm text-muted">{{ __('site.quote.accept_note') }}</p>
                    </form>
                    <form method="post" action="{{ route('quotes.decline', $quote->token) }}" class="mt-5 grid gap-3" x-show="no" x-cloak>
                        @csrf
                        <label class="text-sm text-muted" for="q-reason">{{ __('site.quote.decline_reason') }}</label>
                        <textarea id="q-reason" name="reason" rows="3" class="field" maxlength="500"></textarea>
                        <div><button class="btn btn-sm !rounded-full border border-ink">{{ __('site.quote.decline_send') }}</button></div>
                    </form>
                </div>
            @elseif($status === 'accepted')
                <div id="pay" class="rounded-[24px] bg-surface p-6 md:p-8">
                    <p class="font-semibold text-ink">{{ __('site.quote.accepted', ['date' => bn_digits((string) $quote->accepted_at?->translatedFormat('d M Y'))]) }}</p>
                    @if($next > 0 && $methods)
                        <form method="post" action="{{ route('quotes.pay', $quote->token) }}" class="mt-6">
                            @csrf
                            <h2 class="font-display text-xl font-semibold">{{ $paid > 0 ? __('site.quote.pay_rest') : ($quote->deposit_percent && $quote->deposit_percent < 100 ? __('site.quote.pay_deposit') : __('site.quote.pay_title')) }}</h2>
                            @error('payment_method')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                            <div class="mt-5 grid gap-3">@include('site.partials.payment-methods', ['methods' => $methods, 'manual' => $manual])</div>
                            <button class="btn btn-dark mt-6 !rounded-full">{{ __('site.quote.pay_now', ['amount' => money($next)]) }}</button>
                        </form>
                    @elseif($next <= 0)
                        <p class="mt-2 text-muted">{{ __('site.quote.paid_full') }}</p>
                    @endif
                    @if($receipts->isNotEmpty())
                        <p class="mt-6 text-xs font-semibold uppercase tracking-wider text-muted">{{ __('site.quote.receipts') }}</p>
                        <ul class="mt-2 grid gap-1 text-sm">
                            @foreach($receipts as $o)<li><a class="font-semibold text-primary underline-offset-4 hover:underline" href="{{ $o->invoiceUrl() }}">{{ $o->number }}</a> · {{ money($o->amount) }} · {{ bn_digits((string) $o->paid_at?->translatedFormat('d M Y')) }}</li>@endforeach
                        </ul>
                    @endif
                </div>
            @elseif($status === 'declined')
                <p class="rounded-[24px] bg-surface p-6 text-muted">{{ __('site.quote.declined') }}</p>
            @elseif($status === 'expired')
                <p class="rounded-[24px] bg-surface p-6 text-muted">{{ __('site.quote.expired', ['date' => bn_digits((string) $quote->valid_until?->translatedFormat('d M Y'))]) }}</p>
            @elseif($status === 'draft')
                <p class="rounded-[24px] bg-surface p-6 text-muted">{{ __('site.quote.draft') }}</p>
            @endif
            <div><button type="button" onclick="window.print()" class="text-sm font-semibold text-muted underline-offset-4 hover:underline">{{ __('site.quote.print') }}</button></div>
        </div>
    </div>
</section>
@endsection
