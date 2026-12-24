@if($one === null)
    <p>{{ $problem }}</p>
@else
    @include('filament.pages.software.tender.style')
    @php($columns = array_keys(array_merge(...array_map(fn ($r) => $r, $one['rows'] ?: [[]]))))
    <p style="font-size:.9rem;opacity:.75;overflow-wrap:anywhere">Version {{ $one['version'] }}. {{ $one['source'] }}</p>
    <p style="font-size:.85rem;opacity:.65">As the tool keeps it: _x10 is ten times and _p is in paisa. An empty cell means that the source says nothing.</p>
    <div class="gx-tt" style="max-height:60vh;overflow:auto"><table><thead><tr>@foreach($columns as $c)<th>{{ $c }}</th>@endforeach</tr></thead><tbody>
        @foreach($one['rows'] as $r)<tr>@foreach($columns as $c)<td>{{ is_bool($r[$c] ?? null) ? ($r[$c] ? 'yes' : 'no') : ($r[$c] ?? '') }}</td>@endforeach</tr>@endforeach
    </tbody></table></div>
@endif
