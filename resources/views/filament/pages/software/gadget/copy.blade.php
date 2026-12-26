@if($picture === null)
    <p>{{ $problem ?? 'There is no copy.' }}</p>
@else
    <img src="{{ $picture }}" alt="Copy of the GD" style="max-width:100%;height:auto">
@endif
