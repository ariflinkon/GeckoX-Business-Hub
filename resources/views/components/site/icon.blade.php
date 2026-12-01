@props(['name' => null])
{!! app(\App\Support\IconSprite::class)->use($name, $attributes->get('class', 'h-6 w-6')) !!}
