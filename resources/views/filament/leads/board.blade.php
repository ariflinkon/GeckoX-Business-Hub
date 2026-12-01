<x-filament-panels::page>
    <style>
        .gx-board-bar{display:flex;gap:.5rem;align-items:center;flex-wrap:wrap}
        .gx-board-bar a{padding:.35rem .8rem;border-radius:999px;font-size:.85rem;font-weight:500;color:var(--gray-600);background:var(--gray-100)}
        .gx-board-bar a.on{background:var(--primary-600);color:#fff}
        .gx-board{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(230px,1fr);gap:1rem;overflow-x:auto;padding-bottom:.5rem}
        .gx-col{background:var(--gray-100);border-radius:14px;padding:.75rem;min-height:60vh;display:flex;flex-direction:column;gap:.6rem;transition:background .15s}
        .gx-col.drop{background:color-mix(in oklab,var(--primary-500) 18%,var(--gray-100))}
        .gx-col-h{display:flex;justify-content:space-between;align-items:baseline;padding:.15rem .25rem .35rem;border-bottom:3px solid var(--c);margin-bottom:.2rem}
        .gx-col-h b{font-size:.92rem;color:var(--gray-950)} .gx-col-h span{font-size:.78rem;color:var(--gray-500)}
        .gx-card{display:block;background:#fff;border-radius:10px;padding:.7rem .8rem;box-shadow:0 1px 2px rgb(0 0 0/.06);cursor:grab;border-left:3px solid var(--c)}
        .gx-card:active{cursor:grabbing} .gx-card.dragging{opacity:.45}
        .gx-card h4{font-weight:600;font-size:.9rem;color:var(--gray-950);margin:0}
        .gx-card p{font-size:.78rem;color:var(--gray-500);margin:.15rem 0 0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .gx-card .row{display:flex;justify-content:space-between;align-items:center;margin-top:.5rem;font-size:.78rem;gap:.5rem}
        .gx-card .val{font-weight:600;color:var(--gray-800)}
        .gx-card .due{color:var(--gray-500)} .gx-card .due.late{color:var(--danger-600);font-weight:600} .gx-card .due.today{color:var(--warning-600);font-weight:600}
        .gx-card .who{width:1.5rem;height:1.5rem;border-radius:999px;background:var(--primary-100);color:var(--primary-700);display:grid;place-items:center;font-size:.68rem;font-weight:700}
        .gx-empty{font-size:.8rem;color:var(--gray-400);text-align:center;padding:1rem 0}
        .dark .gx-board-bar a{background:var(--gray-800);color:var(--gray-300)} .dark .gx-board-bar a.on{background:var(--primary-500);color:#fff}
        .dark .gx-col{background:rgb(255 255 255/.04)} .dark .gx-col.drop{background:rgb(255 255 255/.1)}
        .dark .gx-col-h b,.dark .gx-card h4{color:#fff} .dark .gx-card{background:var(--gray-900);box-shadow:none} .dark .gx-card .val{color:var(--gray-200)}
        .dark .gx-card .who{background:rgb(255 255 255/.1);color:var(--gray-200)}
    </style>

    <div class="gx-board-bar">
        <a href="?" @class(['on' => $who === ''])>Everyone</a>
        <a href="?who=mine" @class(['on' => $who === 'mine'])>Only mine</a>
        <span style="font-size:.8rem;color:var(--gray-500);margin-left:auto">Drag a card to move it. Won and lost show the last 30 days.</span>
    </div>

    @php($colors = ['warning' => 'var(--warning-500)', 'info' => 'var(--info-500)', 'primary' => 'var(--primary-500)', 'violet' => 'var(--violet-500)', 'success' => 'var(--success-500)', 'danger' => 'var(--danger-500)'])
    <div class="gx-board" x-data="{ dragging: null, over: null }">
        @foreach($this->getColumns() as $stage => $col)
            <section class="gx-col" style="--c: {{ $colors[$col['color']] ?? 'var(--gray-400)' }}"
                     x-bind:class="{ 'drop': over === '{{ $stage }}' }"
                     x-on:dragover.prevent="over = '{{ $stage }}'" x-on:dragleave="over = null"
                     x-on:drop.prevent="over = null; if (dragging) { $wire.move(dragging, '{{ $stage }}'); dragging = null }">
                <header class="gx-col-h">
                    <b>{{ $col['label'] }} · {{ $col['count'] }}</b>
                    <span>{{ $col['total'] > 0 ? money($col['total']) : '' }}</span>
                </header>
                @forelse($col['leads'] as $lead)
                    <a href="{{ \App\Filament\Resources\Leads\LeadResource::getUrl('edit', ['record' => $lead]) }}" class="gx-card" draggable="true"
                       wire:key="lead-{{ $lead->id }}"
                       x-on:dragstart="dragging = {{ $lead->id }}; $el.classList.add('dragging')" x-on:dragend="$el.classList.remove('dragging')">
                        <h4>{{ $lead->name }}</h4>
                        <p>{{ $lead->company ?: ($lead->service_interest ?: ($lead->phone ?: $lead->email)) }}</p>
                        <div class="row">
                            <span class="val">{{ $lead->value ? money($lead->value) : '' }}</span>
                            @if($lead->next_action_at && in_array($lead->status, \App\Models\Lead::OPEN, true))
                                <span @class(['due', 'late' => $lead->isOverdue(), 'today' => $lead->next_action_at->isToday()]) title="{{ $lead->next_action }}">
                                    {{ $lead->next_action_at->isToday() ? 'Today' : $lead->next_action_at->format('d M') }}
                                </span>
                            @elseif($lead->status === 'lost' && $lead->lost_reason)
                                <span class="due">{{ \Illuminate\Support\Str::limit($lead->lost_reason, 22) }}</span>
                            @endif
                            @if($lead->assignee)
                                <span class="who" title="{{ $lead->assignee->name }}">{{ mb_strtoupper(mb_substr($lead->assignee->name, 0, 1)) }}</span>
                            @endif
                        </div>
                    </a>
                @empty
                    <div class="gx-empty">Nothing here</div>
                @endforelse
                @if($col['count'] > $col['leads']->count())
                    <a class="gx-empty" href="{{ \App\Filament\Resources\Leads\LeadResource::getUrl() }}">+ {{ $col['count'] - $col['leads']->count() }} more in the list</a>
                @endif
            </section>
        @endforeach
    </div>
</x-filament-panels::page>
