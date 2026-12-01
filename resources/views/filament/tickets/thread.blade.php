<div style="display:grid;gap:.9rem">
    @foreach($ticket->messages as $m)
        <div style="border-radius:12px;padding:.9rem 1rem;{{ $m->is_staff ? 'background:color-mix(in oklab,var(--primary-500) 10%,transparent);margin-left:2.5rem' : 'background:color-mix(in oklab,var(--gray-500) 9%,transparent);margin-right:2.5rem' }}">
            <div style="display:flex;justify-content:space-between;gap:1rem;font-size:.8rem;opacity:.75">
                <strong>{{ $m->is_staff ? ($m->user?->name ?? 'Staff').' (GeckoX)' : ($m->user?->name ?? $ticket->user?->name) }}</strong>
                <span>{{ $m->created_at?->format('d M Y, g:i a') }} · {{ $m->created_at?->diffForHumans() }}</span>
            </div>
            <div style="margin-top:.45rem;white-space:pre-line;overflow-wrap:anywhere;font-size:.93rem;line-height:1.6">{{ $m->body }}</div>
            @if($m->attachment)
                <a href="{{ $m->attachmentUrl() }}" style="display:inline-block;margin-top:.5rem;font-size:.85rem;font-weight:600;color:var(--primary-600)">Attachment: {{ $m->attachment_name ?: basename($m->attachment) }}</a>
            @endif
        </div>
    @endforeach
</div>
