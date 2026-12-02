<?php

namespace App\Filament\Support;

use App\Services\Marketing\Campaigns;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

/**
 * Campaigns and automations: one list with a switch for All / E-mail / SMS / WhatsApp (each tab shows how many are
 * running), and a "New" menu that asks which channel first.
 */
trait ChannelTabs
{
    public const CHANNEL_ICONS = ['email' => 'heroicon-o-envelope', 'sms' => 'heroicon-o-chat-bubble-left', 'whatsapp' => 'heroicon-o-chat-bubble-left-right'];

    /** The ones running now: sending or scheduled campaigns, switched-on automations. */
    abstract protected function running(Builder $query): Builder;

    public function getTabs(): array
    {
        $model = static::getResource()::getModel();
        $running = $this->running($model::query())->selectRaw('channel, count(*) as n')->groupBy('channel')->pluck('n', 'channel');
        $badge = fn (?string $c) => ($n = $c ? (int) ($running[$c] ?? 0) : (int) $running->sum()) ? $n.' running' : null;

        $tabs = ['all' => Tab::make('All')->badge($badge(null))];
        foreach (Campaigns::CHANNELS as $key => $label) {
            $tabs[$key] = Tab::make($label)->icon(self::CHANNEL_ICONS[$key])->badge($badge($key))->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('channel', $key));
        }

        return $tabs;
    }

    /** "New …": a menu that asks the channel first (E-mail, SMS or WhatsApp). */
    protected function newAction(string $noun): ActionGroup
    {
        return ActionGroup::make(collect(Campaigns::CHANNELS)->map(fn ($label, $c) => Action::make('create_'.$c)->label($label.' '.$noun)
            ->icon(self::CHANNEL_ICONS[$c])->url(static::getResource()::getUrl('create', ['channel' => $c])))->values()->all())
            ->label('New '.$noun)->icon('heroicon-m-plus')->button()->color('primary');
    }
}
