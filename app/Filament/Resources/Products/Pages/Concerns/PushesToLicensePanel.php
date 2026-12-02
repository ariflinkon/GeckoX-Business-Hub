<?php

namespace App\Filament\Resources\Products\Pages\Concerns;

use App\Services\LicenseProductPush;
use Filament\Notifications\Notification;

/** After saving, the product is added to (or updated on) the License Panel; a problem there never blocks the save. */
trait PushesToLicensePanel
{
    protected function pushToLicensePanel(): void
    {
        $push = app(LicenseProductPush::class);
        if (! $push->applies($this->record)) {
            return;
        }
        $r = rescue(fn () => $push->push($this->record), ['ok' => false, 'error' => 'unexpected error'], report: true);
        if (! $r['ok']) {
            Notification::make()->title('Saved here, but not on the License Panel')->body($r['error'] ?? '')->warning()->persistent()->send();
        } elseif (! empty($r['created'])) {
            Notification::make()->title('Added to the License Panel as '.$r['code'])->success()->send();
        }
    }
}
