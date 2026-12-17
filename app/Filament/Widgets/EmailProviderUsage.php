<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Settings\ChannelSettings;
use App\Services\Mail\MailSetup;
use Filament\Widgets\Widget;

/** Which e-mail API provider is sending now, and how much of each one's daily / monthly / contact limit is used. */
class EmailProviderUsage extends Widget
{
    protected static ?int $sort = 6;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.email-provider-usage';

    /** Shown only to admins, and only when the API providers send order or campaign e-mail. */
    public static function canView(): bool
    {
        return ChannelSettings::canAccess() && in_array('providers', [MailSetup::driver(), MailSetup::marketingDriver(), MailSetup::marketingDriver((string) setting('marketing.fallback'))], true);
    }

    protected function getViewData(): array
    {
        return ['providers' => ChannelSettings::usageRows(), 'url' => ChannelSettings::getUrl(['channel' => 'email'])];
    }
}
