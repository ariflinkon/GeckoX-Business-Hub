@php($queued = array_merge(session('gx_track', []), $trackEvents ?? []))
@if($queued)
<script>window.addEventListener('load',function(){@foreach($queued as $ev)gxTrack(@json($ev['event']),@json((object) ($ev['data'] ?? [])),@json($ev['id'] ?? null));@endforeach});</script>
@endif
