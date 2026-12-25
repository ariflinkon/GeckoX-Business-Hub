<x-filament-panels::page>
    @if($silent !== null)
        <x-filament::section icon="heroicon-o-signal-slash" icon-color="warning" heading="Nothing to show">{{ $silent }}</x-filament::section>
    @else
        <style>
            .gx-face{display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(15rem,1fr))} .gx-face figure{margin:0;border:1px solid var(--gray-200);border-radius:.5rem;overflow:hidden} .dark .gx-face figure{border-color:var(--gray-700)}
            .gx-face figcaption{padding:.5rem .75rem;font-size:.8125rem;color:var(--gray-600)} .dark .gx-face figcaption{color:var(--gray-400)}
            .gx-face .area{height:6.5rem;display:flex;align-items:center;justify-content:center;gap:.6rem;padding:1rem;font-weight:600;font-size:1.1rem} .gx-face .area img{max-height:2.75rem;max-width:100%;object-fit:contain}
            .gx-face .tab{display:flex;align-items:center;gap:.5rem;background:#fff;color:#16242A;border-radius:.4rem .4rem 0 0;padding:.45rem .8rem;font-size:.8125rem;font-weight:400;max-width:100%} .gx-face .tab img{width:1rem;height:1rem} .gx-face .tab span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
            .gx-face .area.look{flex-direction:column;align-items:stretch;justify-content:center;gap:.5rem;font-size:.8125rem} .gx-face .look .line{border-top:3px solid;padding-top:.4rem;display:flex;align-items:center;justify-content:space-between;gap:.5rem} .gx-face .look b{padding:.4rem .7rem;border-radius:.25rem;color:#fff;font-weight:600} .gx-face .look u{text-underline-offset:3px} .gx-face .look i{font-style:normal;padding:0 .4rem;border-radius:.2rem;color:#16242A}
            @foreach($letters as $language => $file)@font-face{font-family:'Preview {{ $language }}';src:url('{{ $file }}') format('woff2');font-weight:100 900;unicode-range:{{ $language === 'en' ? 'U+0000-00FF,U+2010-2027' : 'U+0964-0965,U+0980-09FE,U+200C-200D,U+25CC' }}}@endforeach
            @if($letters !== []).gx-face .area{font-family:'{!! implode("','", array_map(fn ($language) => "Preview $language", array_keys($letters))) !!}',sans-serif}@endif
            .gx-themes{display:grid;gap:.6rem;grid-template-columns:repeat(auto-fill,minmax(10.5rem,1fr))} .gx-themes button{display:flex;align-items:center;gap:.6rem;padding:.55rem .7rem;border:1px solid var(--gray-300);border-radius:.5rem;font-size:.8125rem;text-align:left} .gx-themes button[aria-pressed=true]{outline:2px solid var(--primary-600);outline-offset:1px} .dark .gx-themes button{border-color:var(--gray-600)} .gx-themes span{flex:none;width:2rem;height:2rem;border-radius:.35rem}
        </style>
        <x-filament::section heading="Preview" description="With what you have chosen below. Customers see it after you save.">
            @php($own = $colours + ['ground' => '#F5F7F7', 'deep' => '#0A2E38', 'ink' => '#16242A', 'main' => '#0B4F5C'])
            <div class="gx-face">
                <figure><div class="area" style="background:{{ $own['ground'] }};color:{{ $own['ink'] }}">@if($shown['light'])<img src="{{ $shown['light'] }}" alt="">@else<img src="{{ $shown['icon'] ?? $mark }}" alt="" style="height:2rem">{{ $name }}@endif</div><figcaption>Sign-in, My account and e-mails</figcaption></figure>
                @if($topMenu)
                    <figure><div class="area" style="background:#fff;color:{{ $own['ink'] }};gap:1.1rem;font-size:.95rem"><span style="color:{{ $own['main'] }};border-bottom:3px solid {{ $own['accent'] }}">কাউন্টার</span><span style="font-weight:400">Stock</span><span style="font-weight:400">হিসাব</span></div><figcaption>Menu</figcaption></figure>
                @endif
                <figure><div class="area" style="background:{{ $own['deep'] }};color:#fff">@if($shown['dark'] ?? $shown['light'])<img src="{{ $shown['dark'] ?? $shown['light'] }}" alt="">@else<img src="{{ $shown['icon'] ?? $mark }}" alt="" style="height:2rem">{{ $name }}@endif</div><figcaption>{{ $topMenu ? 'Dark theme' : 'Side menu' }}</figcaption></figure>
                <figure><div class="area" style="background:{{ $topMenu ? '#DDE3E4' : $own['deep'] }}"><img src="{{ $shown['icon'] ?? $mark }}" alt="" style="width:2.25rem;height:2.25rem"></div><figcaption>{{ $topMenu ? 'Phone, home screen' : 'Side menu, folded' }}</figcaption></figure>
                <figure><div class="area" style="background:#DDE3E4;align-items:flex-end;padding-bottom:0"><div class="tab"><img src="{{ $shown['favicon'] ?? $shown['icon'] ?? $mark }}" alt=""><span>{{ $title }}</span></div></div><figcaption>Browser tab</figcaption></figure>
                @if($themes !== [])
                    <figure><div class="area look" style="background:{{ $own['ground'] }};color:{{ $own['ink'] }}"><div class="line" style="border-color:{{ $own['main'] }}"><b style="background:{{ $own['main'] }}">{{ $topMenu ? 'প্রবেশ করুন' : 'নতুন বুকিং' }}</b><u style="color:{{ $own['main'] }}">{{ $topMenu ? 'Sign in' : 'BK-00012' }}</u><i style="background:{{ $own['accent'] }};color:{{ $accentLetters }}">২</i></div></div><figcaption>Buttons, links and marks</figcaption></figure>
                @endif
            </div>
            @if($drawsApp)
                <div wire:key="app-{{ md5($shown['icon'] ?? $mark) }}" x-data="{ picture: @js($shown['icon'] ?? $mark) }" x-init="
                    const image = new Image();
                    image.onload = () => {
                        try {
                            const board = document.createElement('canvas');
                            board.width = board.height = 512;
                            const pen = board.getContext('2d');
                            pen.fillStyle = '#ffffff';
                            pen.fillRect(0, 0, 512, 512);
                            const [wide, high] = [image.naturalWidth || 512, image.naturalHeight || 512];
                            const scale = 512 / Math.max(wide, high);
                            pen.drawImage(image, (512 - wide * scale) / 2, (512 - high * scale) / 2, wide * scale, high * scale);
                            $wire.set('app', board.toDataURL('image/png').split(',')[1], false);
                        } catch (e) {}
                    };
                    image.src = picture;
                "></div>
            @endif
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
        @if($themes !== [])
            <x-filament::section heading="Colour theme" description="One click fills in both colours. Look at the preview, then save.">
                <div class="gx-themes">
                    @foreach($themes as $number => $theme)
                        <button type="button" wire:click="theme({{ $number }})" aria-pressed="{{ strtoupper($theme['main'].$theme['accent']) === strtoupper(($colours['main'] ?? '').($colours['accent'] ?? '')) ? 'true' : 'false' }}"><span style="background:linear-gradient(135deg,{{ $theme['main'] }} 0 62%,{{ $theme['accent'] }} 62%)"></span>{{ $theme['name'] }}</button>
                    @endforeach
                </div>
            </x-filament::section>
        @endif
        {{ $this->form }}
        <p style="font-size:.875rem;color:var(--gray-500)">The logo a customer prints on its own papers is not changed here. Every customer sets that itself. An app that is already installed on a phone keeps its icon until it is installed or updated again.</p>
    @endif
</x-filament-panels::page>
