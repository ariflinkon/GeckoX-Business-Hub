<x-filament-panels::page>
    @if($silent !== null)
        <x-filament::section icon="heroicon-o-signal-slash" icon-color="warning" heading="Nothing to show">{{ $silent }}</x-filament::section>
    @else
        <style>
            .gx-face{display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(15rem,1fr))} .gx-face figure{margin:0;border:1px solid var(--gray-200);border-radius:.5rem;overflow:hidden} .dark .gx-face figure{border-color:var(--gray-700)}
            .gx-face figcaption{padding:.5rem .75rem;font-size:.8125rem;color:var(--gray-600)} .dark .gx-face figcaption{color:var(--gray-400)}
            .gx-face .area{height:6.5rem;display:flex;align-items:center;justify-content:center;gap:.6rem;padding:1rem;font-weight:600;font-size:1.1rem} .gx-face .area img{max-height:2.75rem;max-width:100%;object-fit:contain}
            .gx-face .tab{display:flex;align-items:center;gap:.5rem;background:#fff;color:#16242A;border-radius:.4rem .4rem 0 0;padding:.45rem .8rem;font-size:.8125rem;font-weight:400;max-width:100%} .gx-face .tab img{width:1rem;height:1rem} .gx-face .tab span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        </style>
        <x-filament::section heading="Preview" description="With what you have chosen below. Customers see it after you save.">
            @php($own = $colours + ['ground' => '#F5F7F7', 'deep' => '#0A2E38', 'ink' => '#16242A', 'main' => '#0B4F5C'])
            <div class="gx-face">
                <figure><div class="area" style="background:{{ $own['ground'] }};color:{{ $own['ink'] }}">@if($shown['light'])<img src="{{ $shown['light'] }}" alt="">@else<img src="{{ $shown['icon'] ?? $mark }}" alt="" style="height:2rem">{{ $name }}@endif</div><figcaption>Sign-in, My account and e-mails</figcaption></figure>
                <figure><div class="area" style="background:{{ $own['deep'] }};color:#fff">@if($shown['dark'] ?? $shown['light'])<img src="{{ $shown['dark'] ?? $shown['light'] }}" alt="">@else<img src="{{ $shown['icon'] ?? $mark }}" alt="" style="height:2rem">{{ $name }}@endif</div><figcaption>Side menu</figcaption></figure>
                <figure><div class="area" style="background:{{ $own['deep'] }}"><img src="{{ $shown['icon'] ?? $mark }}" alt="" style="width:2.25rem;height:2.25rem"></div><figcaption>Side menu, folded</figcaption></figure>
                <figure><div class="area" style="background:#DDE3E4;align-items:flex-end;padding-bottom:0"><div class="tab"><img src="{{ $shown['favicon'] ?? $shown['icon'] ?? $mark }}" alt=""><span>{{ $name }}</span></div></div><figcaption>Browser tab</figcaption></figure>
            </div>
            @if($draws)
                {{-- Mail programs show no SVG: the browser draws it as a PNG, which is sent along when saving. --}}
                <div wire:key="mail-{{ md5($shown['light']) }}" x-data="{ picture: @js($shown['light']) }" x-init="
                    const image = new Image();
                    image.onload = () => {
                        try {
                            const ratio = (image.naturalWidth || 300) / (image.naturalHeight || 100);
                            const board = document.createElement('canvas');
                            board.height = Math.round(Math.min(108, 720 / ratio));
                            board.width = Math.round(board.height * ratio);
                            board.getContext('2d').drawImage(image, 0, 0, board.width, board.height);
                            $wire.set('mail', board.toDataURL('image/png').split(',')[1], false);
                        } catch (e) {}
                    };
                    image.src = picture;
                "></div>
            @endif
        </x-filament::section>
        {{ $this->form }}
        <p style="font-size:.875rem;color:var(--gray-500)">The logo an agency prints on its own invoices, vouchers and receipts is not changed here. Every agency sets that itself.</p>
    @endif
</x-filament-panels::page>
