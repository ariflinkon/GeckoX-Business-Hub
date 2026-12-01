<?php

namespace App\Support;

/**
 * Icons are drawn once per page: each <x-site.icon> prints a tiny <svg><use/></svg>,
 * and the layout prints every used icon once as a <symbol> at the end of <body>.
 * This keeps pages small even with large menus full of icons.
 */
class IconSprite
{
    /** @var array<string, string> id => inner SVG markup */
    protected array $used = [];

    public function use(?string $name, string $class = 'h-6 w-6'): string
    {
        $name = $name ?: 'sparkles';
        $id = 'gi-'.$name;
        if (! isset($this->used[$id])) {
            try {
                $svg = svg('heroicon-o-'.$name)->contents();
            } catch (\Throwable) {
                return $name === 'sparkles' ? '' : $this->use('sparkles', $class);
            }
            $this->used[$id] = trim(preg_replace(['/<svg[^>]*>/', '/<\/svg>/'], '', $svg));
        }

        return '<svg class="'.e($class).'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><use href="#'.$id.'"/></svg>';
    }

    public function render(): string
    {
        if (! $this->used) {
            return '';
        }
        $symbols = '';
        foreach ($this->used as $id => $inner) {
            $symbols .= '<symbol id="'.$id.'" viewBox="0 0 24 24">'.$inner.'</symbol>';
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" width="0" height="0" style="position:absolute" aria-hidden="true">'.$symbols.'</svg>';
    }
}
