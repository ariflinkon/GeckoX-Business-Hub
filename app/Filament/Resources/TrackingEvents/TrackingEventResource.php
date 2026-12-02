<?php

namespace App\Filament\Resources\TrackingEvents;

use App\Models\Lead;
use App\Models\Order;
use App\Models\TrackingEvent;
use App\Support\AdminCache;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Server-side conversion calls and what Meta, TikTok or Google answered. Kept 60 days. */
class TrackingEventResource extends Resource
{
    protected static ?string $model = TrackingEvent::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-signal';

    protected static string|UnitEnum|null $navigationGroup = 'Ads & tracking';

    protected static ?string $navigationParentItem = 'Ad Campaigns';

    protected static ?int $navigationSort = 30;

    protected static ?string $modelLabel = 'conversion event';

    protected static ?string $pluralModelLabel = 'Conversion log';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = AdminCache::remember('badge:'.static::class, fn () => TrackingEvent::where('status', 'failed')->where('created_at', '>=', now()->subDay())->count());

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime('d M, H:i:s')->sortable(),
                TextColumn::make('platform')->formatStateUsing(fn (string $state) => TrackingEvent::PLATFORMS[$state] ?? $state),
                TextColumn::make('event')->description(fn (TrackingEvent $e) => $e->event_id),
                TextColumn::make('value')->money(fn (TrackingEvent $e) => $e->currency ?: 'BDT')->placeholder('—'),
                TextColumn::make('status')->badge()->formatStateUsing(fn (string $state, TrackingEvent $e) => ($state === 'sent' ? 'Sent' : 'Failed').($e->http_status ? ' · '.$e->http_status : ''))
                    ->color(fn (string $state) => $state === 'sent' ? 'success' : 'danger'),
                TextColumn::make('subject')->label('For')->state(fn (TrackingEvent $e) => match (true) {
                    $e->subject instanceof Order => 'Order '.$e->subject->number,
                    $e->subject instanceof Lead => 'Lead: '.$e->subject->name,
                    default => null,
                })->placeholder('—'),
                TextColumn::make('response')->label('Answer')->limit(70)->tooltip(fn (TrackingEvent $e) => $e->response)->placeholder('—')->fontFamily('mono')->size('xs'),
            ])
            ->filters([
                SelectFilter::make('platform')->options(TrackingEvent::PLATFORMS),
                SelectFilter::make('status')->options(['sent' => 'Sent', 'failed' => 'Failed']),
                SelectFilter::make('event')->options(fn () => TrackingEvent::query()->distinct()->orderBy('event')->pluck('event', 'event')->all()),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No server-side events yet')
            ->emptyStateDescription('Add a Meta Conversions API token, TikTok Events API token or GA4 API secret in Settings → Pixels & tracking. Each lead and paid order then shows up here with the platform\'s answer.');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListTrackingEvents::route('/')];
    }
}
