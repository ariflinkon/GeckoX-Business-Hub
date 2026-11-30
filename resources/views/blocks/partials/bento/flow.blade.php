{{-- AI automation: message in, AI reply, order recorded, customer notified --}}
@php
    $nodes = [
        ['icon' => 'chat-bubble-left-right', 'label' => __('site.ui.flow_msg'), 'sub' => 'WhatsApp · Messenger'],
        ['icon' => 'sparkles', 'label' => __('site.ui.flow_ai'), 'sub' => __('site.ui.flow_ai_sub'), 'hot' => true],
        ['icon' => 'table-cells', 'label' => __('site.ui.flow_order'), 'sub' => __('site.ui.flow_order_sub')],
        ['icon' => 'bell-alert', 'label' => __('site.ui.flow_notify'), 'sub' => 'SMS · Email'],
    ];
@endphp
<div class="relative rounded-xl border border-white/[0.08] bg-dark/60 p-4 sm:p-5">
    <ol class="relative grid gap-3 sm:grid-cols-4 sm:gap-4">
        @foreach($nodes as $k => $node)
            <li class="relative flex items-center gap-3 sm:block">
                @if(!$loop->last)
                    <svg class="absolute left-[19px] top-10 h-6 w-1 sm:left-auto sm:right-[-18px] sm:top-[19px] sm:h-1 sm:w-5" preserveAspectRatio="none" viewBox="0 0 20 4"><line x1="0" y1="2" x2="20" y2="2" stroke="var(--gx-accent)" stroke-width="2" class="flow-line hidden sm:block"/></svg>
                    <span class="absolute left-[19px] top-10 h-3 w-px bg-accent/40 sm:hidden"></span>
                @endif
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg border {{ !empty($node['hot']) ? 'border-accent bg-accent text-dark shadow-[0_0_0_4px_color-mix(in_oklab,var(--gx-accent)_18%,transparent)]' : 'border-white/12 bg-white/[0.04] text-paper/75' }}">
                    <x-site.icon :name="$node['icon']" class="h-[18px] w-[18px]" />
                </span>
                <span class="block sm:mt-3">
                    <span class="block text-[13px] font-semibold leading-snug text-paper">{{ $node['label'] }}</span>
                    <span class="block text-[11px] leading-snug text-paper/45">{{ $node['sub'] }}</span>
                </span>
            </li>
        @endforeach
    </ol>
    <div class="mt-4 flex items-center gap-2 border-t border-white/[0.07] pt-3.5 text-[11px] text-paper/50 {{ is_bn() ? '' : 'font-mono' }}">
        <span class="live-dot"></span> {{ __('site.ui.flow_status') }}
    </div>
</div>
