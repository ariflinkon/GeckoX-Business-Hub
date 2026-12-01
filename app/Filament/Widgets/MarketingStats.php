<?php

namespace App\Filament\Widgets;

use App\Models\CheckoutCart;
use App\Models\Contact;
use App\Models\MarketingMessage;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class MarketingStats extends StatsOverviewWidget
{
    protected static ?int $sort = 4;

    protected ?string $heading = 'Marketing (30 days)';

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $since = now()->subDays(30);
        $sent = MarketingMessage::where('channel', 'email')->where('status', 'sent')->where('sent_at', '>=', $since);
        $n = (clone $sent)->count();
        $opened = (clone $sent)->whereNotNull('opened_at')->count();
        $clicked = (clone $sent)->whereNotNull('clicked_at')->count();
        $won = CheckoutCart::where('recovered', true)->where('converted_at', '>=', $since);

        return [
            Stat::make('Contacts', number_format(Contact::count()))
                ->icon('heroicon-o-user-group')
                ->description(number_format(Contact::where('email_opt_in', true)->whereNull('unsubscribed_at')->count()).' agreed to get offers')
                ->url(route('filament.admin.resources.contacts.index'))
                ->extraAttributes(['class' => 'gx-stat gx-tone-leaf']),
            Stat::make('E-mails sent', number_format($n))
                ->icon('heroicon-o-envelope')
                ->description(number_format(MarketingMessage::whereIn('channel', ['sms', 'whatsapp'])->where('status', 'sent')->where('sent_at', '>=', $since)->count()).' SMS / WhatsApp')
                ->url(route('filament.admin.resources.marketing-campaigns.index'))
                ->extraAttributes(['class' => 'gx-stat gx-tone-sky']),
            Stat::make('Opened', $n ? round($opened * 100 / $n).'%' : '—')
                ->icon('heroicon-o-eye')
                ->description(($n ? round($clicked * 100 / $n) : 0).'% clicked a link')
                ->extraAttributes(['class' => 'gx-stat gx-tone-violet']),
            Stat::make('Won back by reminders', number_format((clone $won)->count()))
                ->icon('heroicon-o-arrow-uturn-left')
                ->description(money((float) (clone $won)->sum('amount')).' recovered')->descriptionColor('success')
                ->url(route('filament.admin.resources.checkout-carts.index'))
                ->extraAttributes(['class' => 'gx-stat gx-tone-spark']),
        ];
    }
}
