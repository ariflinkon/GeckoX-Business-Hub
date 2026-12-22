@if($one === null)<p>{{ $problem }}</p>@else
@php($page = \App\Filament\Resources\CloudProjects\Pages\ProjectPage::class)
@include('filament.pages.cloud-project.tender.style')
<dl style="display:grid;grid-template-columns:minmax(9rem,auto) 1fr;gap:.45rem 1.25rem;font-size:.9rem">
    @foreach(['Plan' => ($one['access']['plan'] ?? 'None').', '.str_replace('_', ' ', $one['access']['state']), 'Ends' => $one['access']['ends_at'] === null ? '—' : $page::time($one['access']['ends_at']), 'Document analyses this month' => $one['access']['analyses_used'], 'Company details filled in' => $one['completeness'].'%', 'Joined' => $page::time($one['company']['created_at']), 'Support may look until' => $one['company']['support_until'] === null ? 'No consent' : $page::time($one['company']['support_until']).' (in Settings, Protected area)'] as $label => $value)<dt style="opacity:.7">{{ $label }}</dt><dd>{{ $value }}</dd>@endforeach
</dl>
<div class="gx-tt"><table><thead><tr><th>Name</th><th>E-mail</th><th>Phone</th><th>Role</th><th>License</th></tr></thead><tbody>
    @foreach($one['users'] as $u)<tr><td>{{ $u['name'] }}@if($u['suspended']) (suspended)@endif</td><td>{{ $u['email'] }}</td><td>{{ $u['phone'] ?? '—' }}</td><td>{{ ucfirst($u['role']) }}</td><td>{{ $u['license'] ?? '—' }}</td></tr>@endforeach
</tbody></table></div>
@endif
