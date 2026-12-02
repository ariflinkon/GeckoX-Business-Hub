{{-- Technology slide visual when no image is uploaded: a business software window (stock and sales), with two floating notes.
     The figures are an example and say so; wording comes from lang/{locale}/site.php → ui. --}}
@php
    $n = fn ($v) => bn_digits($v);
    $items = __('site.ui.items');
    $rows = [[$items[0] ?? '', 420, 'ok'], [$items[1] ?? '', 36, 'low'], [$items[2] ?? '', 180, 'exp'], [$items[3] ?? '', 260, 'ok']];
    $bars = [38, 52, 44, 61, 58, 72, 84];
@endphp
<div class="relative mx-auto max-w-[560px] lg:mr-0" aria-hidden="true">
    <div class="frame relative">
        <div class="frame-bar"><i></i><i></i><i></i><span class="ml-auto text-xs text-muted">{{ __('site.ui.example') }}</span></div>
        <div class="p-5 sm:p-7">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-sm font-semibold text-ink">{{ __('site.ui.stock') }}</p>
                    <p class="text-xs text-muted">{{ __('site.ui.today') }}</p>
                </div>
                <div class="flex items-end gap-1" style="height:34px">
                    @foreach($bars as $b)<span class="w-2.5 rounded-sm {{ $loop->last ? 'bg-ink' : 'bg-line' }}" style="height:{{ $b }}%"></span>@endforeach
                </div>
            </div>
            <div class="mt-6 grid grid-cols-3 gap-4">
                @foreach([['sales', '৳'.$n('48,260')], ['in_stock', $n('1,946')], ['expiring', $n('12')]] as [$k, $v])
                    <div>
                        <p class="text-xs leading-snug text-muted">{{ __('site.ui.'.$k) }}</p>
                        <p class="mt-1 font-display text-[22px] font-semibold leading-none tracking-tight text-ink sm:text-[28px]">{{ $v }}</p>
                    </div>
                @endforeach
            </div>
            <table class="mt-6 w-full text-left text-xs">
                <thead class="text-muted"><tr class="border-b border-line"><th class="pb-2 font-medium">{{ __('site.ui.item') }}</th><th class="pb-2 text-right font-medium">{{ __('site.ui.qty') }}</th><th class="pb-2 pl-4 text-right font-medium">{{ __('site.ui.status') }}</th></tr></thead>
                <tbody>
                    @foreach($rows as [$name, $qty, $st])
                        <tr class="border-b border-line last:border-0">
                            <td class="py-2.5 font-medium text-ink">{{ $name }}</td>
                            <td class="py-2.5 text-right tabular-nums text-ink/80">{{ $n($qty) }}</td>
                            <td class="py-2.5 pl-4 text-right"><span class="gx-st gx-st-{{ $st }}">{{ __('site.ui.st_'.$st) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Invoice note --}}
    <div class="float-y absolute -left-6 -bottom-8 hidden w-[244px] rounded-[10px] border border-line bg-paper p-4 shadow-[0_24px_48px_-20px_rgba(0,0,0,.3)] sm:block lg:-left-14">
        <div class="flex items-center gap-2.5">
            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-ink text-paper"><x-site.icon name="document-text" class="h-4 w-4" /></span>
            <span class="min-w-0 flex-1">
                <span class="block text-xs font-semibold text-ink">{{ __('site.ui.invoice') }} #{{ $n('2381') }}</span>
                <span class="block text-xs text-muted">৳{{ $n('4,820') }} · {{ __('site.ui.paid_bkash') }}</span>
            </span>
        </div>
        <p class="mt-3 flex items-center gap-1.5 border-t border-line pt-3 text-xs font-medium text-primary"><x-site.icon name="check-circle" class="h-4 w-4" />{{ __('site.ui.reorder') }}</p>
    </div>

    <div class="float-y absolute -bottom-5 right-6 hidden items-center gap-2 rounded-full border border-line bg-paper px-3.5 py-2 text-xs font-semibold text-ink shadow-[0_16px_32px_-16px_rgba(0,0,0,.3)] sm:flex" style="animation-delay:-3s">
        <x-site.icon name="cloud-arrow-up" class="h-4 w-4 text-primary" />{{ __('site.ui.offline') }}
    </div>
</div>
