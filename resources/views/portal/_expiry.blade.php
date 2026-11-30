@if($license->expires_at)
    <span class="block">{{ bn_digits($license->expires_at->translatedFormat('d M Y')) }}</span>
    @php($left = $license->daysLeft())
    <span class="block text-xs {{ $left < 0 ? 'text-red-700' : ($left <= 14 ? 'text-amber-700' : 'text-muted') }}">{{ $left < 0 ? trans_choice('portal.days_over', abs($left), ['n' => bn_digits((string) abs($left))]) : trans_choice('portal.days_left', $left, ['n' => bn_digits((string) $left)]) }}</span>
@elseif($license->type === 'lifetime')
    <span class="text-muted">{{ __('portal.never') }}</span>
@elseif($license->type === 'term')
    <span class="text-xs text-muted">{{ __('portal.starts_on_activation') }}</span>
@else
    <span class="text-muted">—</span>
@endif
