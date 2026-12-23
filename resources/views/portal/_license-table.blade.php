<div class="pt-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="pt-table">
            <thead><tr><th>{{ __('portal.col.product') }}</th><th>{{ __('portal.col.status') }}</th><th>{{ __('portal.col.expires') }}</th><th class="hidden md:table-cell">{{ __('portal.col.devices') }}</th><th></th></tr></thead>
            <tbody>
            @foreach($licenses as $l)
                @php($face = app(\App\Services\ToolFace::class)->of($l->product_code))
                <tr>
                    <td>
                        <a href="{{ route('portal.license', $l->license_id) }}" class="font-semibold hover:text-primary">@if($face)<img src="{{ \App\Services\ToolFace::icon($face) }}" alt="" class="mr-2 inline-block h-6 w-6 object-contain align-middle">{{ \App\Services\ToolFace::name($face) }}@else{{ $l->product_name ?: $l->product_code }}@endif</a>
                        <span class="mt-0.5 block font-mono text-xs text-muted">{{ $l->license_id }}@if($l->plan_name) · {{ $l->plan_name }}@elseif($l->period) · {{ $l->period }}@endif</span>
                    </td>
                    <td>@include('portal._badge', ['license' => $l])</td>
                    <td class="text-sm">@include('portal._expiry', ['license' => $l])</td>
                    <td class="hidden md:table-cell text-sm">@if($l->max_devices && ! \App\Services\OnlineTools::is($l->product_code)){{ bn_digits($l->active_devices) }} / {{ bn_digits($l->max_devices) }}@else<span class="text-muted">—</span>@endif</td>
                    <td class="text-right whitespace-nowrap">
                        @if(\App\Services\OnlineTools::is($l->product_code))<a href="{{ \App\Services\OnlineTools::openUrl($l->product_code) }}" class="btn btn-dark btn-sm">{{ \App\Services\OnlineTools::text($l->product_code, 'open_tool') }}</a>@endif
                        @if($l->renewable())
                            <a href="{{ route('portal.license', $l->license_id) }}#renew" class="btn {{ in_array($l->state(), ['expiring', 'grace', 'expired'], true) ? 'btn-primary' : 'btn-ghost' }} btn-sm">{{ __('portal.renew') }}</a>
                            <a href="{{ route('portal.license', $l->license_id) }}#renew" class="btn btn-ghost btn-sm hidden sm:inline-flex">{{ __('portal.extend') }}</a>
                        @elseif($l->upgradeable())
                            <a href="{{ route('portal.license', $l->license_id) }}#upgrade" class="btn btn-primary btn-sm">{{ __('portal.upgrade') }}</a>
                        @endif
                        <a href="{{ route('portal.license', $l->license_id) }}" class="btn btn-ghost btn-sm">{{ __('portal.manage') }}</a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
