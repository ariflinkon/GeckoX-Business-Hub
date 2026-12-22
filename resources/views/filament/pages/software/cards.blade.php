<div class="gx-sl">
    @foreach($facts as [$label, $value, $more, $tone, $url])
        @if($url)<a href="{{ $url }}" class="{{ $tone }}" wire:navigate>@else<div class="c {{ $tone }}">@endif
            <span class="l">{{ $label }}</span><span class="v" style="display:block">{{ $value }}</span><span class="s">{{ $more }}</span>
        @if($url)</a>@else</div>@endif
    @endforeach
</div>
