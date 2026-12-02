@php
    $problems = $p['errors'] ?? [];
    $labels = ['created' => 'New', 'updated' => 'Update'];
@endphp
<div class="gx-imp">
    <style>
        .gx-imp{display:flex;flex-direction:column;gap:1rem;font-size:.875rem;line-height:1.5;color:var(--gray-700)}
        .dark .gx-imp{color:var(--gray-300)}
        .gx-imp-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.5rem}
        .gx-imp-kpi{padding:.6rem .75rem;border-radius:.6rem;background:var(--gray-50)}
        .dark .gx-imp-kpi{background:rgb(255 255 255/.05)}
        .gx-imp-kpi b{display:block;font-size:1.25rem;font-weight:600;color:var(--gray-950)}
        .dark .gx-imp-kpi b{color:#fff}
        .gx-imp-kpi span{font-size:.8rem;color:var(--gray-500)}
        .gx-imp-kpi.bad b{color:var(--danger-600)}
        .gx-imp h4{font-size:.8rem;font-weight:600;text-transform:uppercase;letter-spacing:.04em;color:var(--gray-500);margin:0 0 .35rem}
        .gx-imp ul{margin:0;padding:0;list-style:none;display:flex;flex-direction:column;gap:.25rem;max-height:14rem;overflow:auto}
        .gx-imp li{display:flex;gap:.6rem}
        .gx-imp li em{font-style:normal;color:var(--gray-500);min-width:4.2rem;flex:none}
        .gx-imp .tag{font-size:.75rem;font-weight:600;padding:0 .45rem;border-radius:999px;background:var(--primary-50);color:var(--primary-700);flex:none}
        .dark .gx-imp .tag{background:rgb(255 255 255/.08);color:var(--primary-300)}
        .gx-imp .err{color:var(--danger-600)}
        .gx-imp .note{color:var(--gray-500);font-size:.8rem}
        @media (max-width:640px){.gx-imp-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}
    </style>

    <div class="gx-imp-kpis">
        <div class="gx-imp-kpi"><b>{{ $p['created'] ?? 0 }}</b><span>new</span></div>
        <div class="gx-imp-kpi"><b>{{ $p['updated'] ?? 0 }}</b><span>will change</span></div>
        <div class="gx-imp-kpi"><b>{{ $p['unchanged'] ?? 0 }}</b><span>already the same</span></div>
        <div @class(['gx-imp-kpi', 'bad' => count($problems)])><b>{{ count($problems) }}</b><span>with problems</span></div>
    </div>

    @if (! empty($p['sample']))
        <div>
            <h4>First changes</h4>
            <ul>
                @foreach ($p['sample'] as [$line, $action, $title])
                    <li><em>Row {{ $line }}</em><span class="tag">{{ $labels[$action] ?? $action }}</span><span>{{ $title }}</span></li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($problems)
        <div>
            <h4>Problems (these rows are skipped)</h4>
            <ul>
                @foreach (array_slice($problems, 0, 50) as [$line, $msg])
                    <li><em>Row {{ $line }}</em><span class="err">{{ $msg }}</span></li>
                @endforeach
                @if (count($problems) > 50)
                    <li class="note">and {{ count($problems) - 50 }} more</li>
                @endif
            </ul>
        </div>
    @endif

    @if (! empty($p['missing']))
        <p class="note">New rows need these columns, which the file does not have: {{ implode(', ', $p['missing']) }}.</p>
    @endif
    @if (! empty($p['ignored']))
        <p class="note">Not used: {{ implode(', ', array_slice($p['ignored'], 0, 10)) }}{{ count($p['ignored']) > 10 ? ', ...' : '' }}. Only known columns are read.</p>
    @endif
    @if (($p['created'] ?? 0) + ($p['updated'] ?? 0) > 0)
        <p class="note">Nothing is saved until you press Import. Columns missing from the file keep their current values.</p>
    @endif
</div>
