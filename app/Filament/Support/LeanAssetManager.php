<?php

namespace App\Filament\Support;

use Filament\Support\Assets\AssetManager;

/**
 * Leaves out Filament's Laravel Echo script (about 90 KB) when the panel does not use live broadcasting,
 * which is the case on this site. Everything else is Filament's own asset list.
 */
class LeanAssetManager extends AssetManager
{
    public function getScripts(?array $packages = null, bool $withCore = true): array
    {
        $assets = parent::getScripts($packages, $withCore);

        if (filled(config('filament.broadcasting.echo'))) {
            return $assets;
        }

        return array_filter($assets, fn ($asset) => $asset->getId() !== 'echo');
    }
}
