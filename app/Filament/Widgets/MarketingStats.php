<?php

namespace App\Filament\Widgets;

use App\Models\CheckoutCart;
use App\Models\Contact;
use App\Models\MarketingMessage;
use App\Support\AdminCache;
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

    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $x = AdminCache::remember('dash:marketing', function () {
            $since = now()->subDays(30);
            $mail = MarketingMessage::where('channel', 'email')->where('status', 'sent')->where('sent_at', '>=', $since)
                ->selectRaw('count(*) as n, sum(opened_at is not null) as opened, sum(clicked_at is not null) as clicked')->first();
            $won = CheckoutCart::where('recovered', true)->where('converted_at', '>=', $since)->selectRaw('count(*) as n, sum(amount) as total')->first();

            return [
                'n' => (int) $mail?->n, 'opened' => (int) $mail?->opened, 'clicked' => (int) $mail?->clicked,
                'texts' => MarketingMessage::whereIn('channel', ['sms', 'whatsapp'])->where('status', 'sent')->where('sent_at', '>=', $since)->count(),
                'contacts' => Contact::count(), 'opted' => Contact::where('email_opt_in', true)->whereNull('unsubscribed_at')->count(),
                'won' => (int) $won?->n, 'won_sum' => (float) $won?->total,
            ];
        });
        [$n, $opened, $clicked] = [$x['n'], $x['opened'], $x['clicked']];

        return [
            Stat::make('Contacts', number_format($x['contacts']))
                ->icon('heroicon-o-user-group')
                ->description(number_format($x['opted']).' agreed to get offers')
                ->url(route('filament.admin.resources.contacts.index'))
                ->extraAttributes(['class' => 'gx-stat gx-tone-leaf']),
            Stat::make('E-mails sent', number_format($n))
                ->icon('heroicon-o-envelope')
                ->description(number_format($x['texts']).' SMS / WhatsApp')
                ->url(route('filament.admin.resources.marketing-campaigns.index'))
                ->extraAttributes(['class' => 'gx-stat gx-tone-sky']),
            Stat::make('Opened', $n ? round($opened * 100 / $n).'%' : '—')
                ->icon('heroicon-o-eye')
                ->description(($n ? round($clicked * 100 / $n) : 0).'% clicked a link')
                ->extraAttributes(['class' => 'gx-stat gx-tone-violet']),
            Stat::make('Won back by reminders', number_format($x['won']))
                ->icon('heroicon-o-arrow-uturn-left')
                ->description(money($x['won_sum']).' recovered')->descriptionColor('success')
                ->url(route('filament.admin.resources.checkout-carts.index'))
                ->extraAttributes(['class' => 'gx-stat gx-tone-spark']),
        ];
    }
}
