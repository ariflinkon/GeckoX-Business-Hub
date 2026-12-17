{{-- A rendered e-mail in a sandboxed frame (no scripts run), sized like a phone or a desktop inbox. --}}
<div x-data="{ wide: true }" style="display:grid;gap:.5rem">
    <div style="display:flex;gap:.5rem;align-items:center;font-size:.8rem;color:var(--gray-500)">
        <span style="flex:1"><strong>{{ $subject }}</strong>@if(!empty($size)) · {{ $size }}@endif</span>
        <button type="button" x-on:click="wide = true" x-bind:style="wide ? 'font-weight:600' : ''">Desktop</button>
        <button type="button" x-on:click="wide = false" x-bind:style="wide ? '' : 'font-weight:600'">Phone</button>
    </div>
    <iframe sandbox="" title="E-mail preview" srcdoc="{{ $html }}" x-bind:style="'width:' + (wide ? '100%' : '390px') + ';height:640px;border:1px solid rgb(127 127 127 / .25);border-radius:12px;background:#fff;margin:0 auto;display:block'"></iframe>
</div>
