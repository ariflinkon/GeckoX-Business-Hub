@php($wa = setting('general.whatsapp'))
@php($ms = setting('general.messenger'))
@if($wa || $ms)
<div class="fixed bottom-4 right-4 z-40 flex flex-col items-end gap-2">
    <div id="chat-pop" hidden class="card w-64 p-2 shadow-[0_20px_50px_-15px_rgba(0,0,0,.35)]">
        <p class="px-3 pt-2 pb-1 text-sm font-semibold">{{ __('site.common.chat') }}</p>
        @if($wa)
            <a href="https://wa.me/{{ preg_replace('/\D/', '', $wa) }}" target="_blank" rel="noopener" onclick="window.gxTrack&&gxTrack('Contact',{channel:'whatsapp'})" class="flex items-center gap-3 rounded-xl px-3 py-2.5 hover:bg-paper">
                <span class="grid h-8 w-8 place-items-center rounded-full bg-[#25D366] text-white"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><path d="M20.5 3.5A11.8 11.8 0 0 0 2 17.7L.5 23.5l6-1.6A11.8 11.8 0 0 0 20.5 3.5ZM12 21.3a9.7 9.7 0 0 1-5-1.4l-.4-.2-3.6.9 1-3.5-.2-.4A9.8 9.8 0 1 1 12 21.3Zm5.4-7.3c-.3-.1-1.8-.9-2-1-.3-.1-.5-.1-.7.1l-.9 1.2c-.2.2-.3.2-.6.1a8 8 0 0 1-4-3.5c-.3-.5.3-.5.9-1.6.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6a1.1 1.1 0 0 0-.8.4 3.4 3.4 0 0 0-1 2.5 5.9 5.9 0 0 0 1.2 3.1 13.4 13.4 0 0 0 5.2 4.6c1.9.8 2.6.9 3.6.7.6-.1 1.8-.7 2-1.4.3-.7.3-1.3.2-1.4l-.5-.4Z"/></svg></span>
                <span class="text-sm font-medium">{{ __('site.common.whatsapp') }}</span>
            </a>
        @endif
        @if($ms)
            <a href="https://m.me/{{ ltrim($ms, '@') }}" target="_blank" rel="noopener" onclick="window.gxTrack&&gxTrack('Contact',{channel:'messenger'})" class="flex items-center gap-3 rounded-xl px-3 py-2.5 hover:bg-paper">
                <span class="grid h-8 w-8 place-items-center rounded-full bg-[#0866FF] text-white"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.4 2 2 6.1 2 11.7c0 2.9 1.2 5.5 3.2 7.2V22l3-1.6c.9.2 1.8.4 2.8.4 5.6 0 10-4.1 10-9.7S17.6 2 12 2Zm1 13-2.6-2.7-5 2.7 5.5-5.8 2.6 2.7 4.9-2.7L13 15Z"/></svg></span>
                <span class="text-sm font-medium">{{ __('site.common.messenger') }}</span>
            </a>
        @endif
    </div>
    <button data-toggle="#chat-pop" aria-expanded="false" class="grid h-14 w-14 place-items-center rounded-full bg-primary text-primary-ink shadow-[0_14px_30px_-10px_rgba(0,0,0,.45)] hover:scale-105 transition" aria-label="{{ __('site.common.chat') }}">
        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a8.5 8.5 0 0 1-12.6 7.4L3 21l1.6-5.2A8.5 8.5 0 1 1 21 12Z"/><path d="M8.5 11h.01M12 11h.01M15.5 11h.01"/></svg>
    </button>
</div>
@endif
