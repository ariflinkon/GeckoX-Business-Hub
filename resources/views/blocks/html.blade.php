<div @if(!empty($d['anchor'])) id="{{ $d['anchor'] }}" @endif>{!! t($d['code'] ?? null) ?: ($d['code_raw'] ?? '') !!}</div>
