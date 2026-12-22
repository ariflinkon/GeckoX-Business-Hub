@if($one === null)<p>{{ $problem }}</p>@else
@php
    $page = \App\Filament\Resources\CloudProjects\Pages\TenderReports::class;
    [$m, $t] = [$one['match'], $one['tender']];
    $money = fn ($n) => $n === null ? '—' : '৳'.number_format((float) $n);
@endphp
@include('filament.pages.cloud-project.tender.style')
<dl style="display:grid;grid-template-columns:minmax(9rem,auto) 1fr;gap:.45rem 1.25rem;font-size:.9rem">
    @foreach(['Company' => $m['company'], 'Customer wrote' => $m['report_note'] ?? '—', 'Result' => $page::label($m['verdict']), 'Reason' => $page::label($m['reason']), 'Match' => $m['score'].' of 100', 'Document type' => $m['document_type'] ?? '—', 'Estimate' => $money($t['estimate']), 'Rule version' => $m['rule_version']] as $label => $value)<dt style="opacity:.7">{{ $label }}</dt><dd>{{ $value }}</dd>@endforeach
    <dt style="opacity:.7">Official notice</dt><dd><a href="{{ $t['official_url'] }}" target="_blank" rel="noopener noreferrer" style="text-decoration:underline">{{ $t['external_id'] }}</a></dd>
</dl>
<div class="gx-tt"><table><thead><tr><th>Part of the score</th><th>Points</th><th>Why</th></tr></thead><tbody>
    @foreach($m['factors'] as $key => $f)<tr><td>{{ $page::label($key) }}</td><td>{{ $f['points'] }} of {{ $f['max'] }}</td><td>{{ $page::label($f['reason']) }}</td></tr>@endforeach
</tbody></table></div>
<div class="gx-tt"><table><thead><tr><th>Requirement</th><th>Clause</th><th>Needed</th><th>State</th><th>Source</th></tr></thead><tbody>
    @foreach($m['checks'] as $c)<tr><td>{{ $page::label($c['key']) }}</td><td>{{ $c['clause'] ?? '—' }}</td><td>{{ $money($c['min']) }}@if($c['max'] !== null) to {{ $money($c['max']) }}@endif</td><td>{{ $page::label($c['status']) }}</td><td>{{ $page::label($c['source']) }}</td></tr>@endforeach
</tbody></table></div>
<p style="font-size:.85rem;opacity:.7">The customer's own figures are not shown here.</p>
@endif
