<?php

namespace App\Filament\Resources\Broadcasts\RelationManagers;

use App\Models\MarketingMessage;
use App\Models\SmsMessage;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Who got a campaign or automation message, and who opened, clicked or unsubscribed. Used by campaigns and automations. */
class RecipientsRelationManager extends RelationManager
{
    protected static string $relationship = 'messages';

    protected static ?string $title = 'Recipients';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return ! method_exists($ownerRecord, 'editable') || ! $ownerRecord->editable();
    }

    public function table(Table $table): Table
    {
        $email = fn () => $this->getOwnerRecord()->channel === 'email';
        $sms = (new MarketingMessage)->getMorphClass();

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('contact')->addSelect(['delivered_at' => SmsMessage::query()->select('delivered_at')
                ->where('related_type', $sms)->whereColumn('related_id', 'marketing_messages.id')->latest('id')->limit(1)]))
            ->columns([
                TextColumn::make('contact.name')->label('Person')->placeholder('—')->searchable()
                    ->description(fn (MarketingMessage $m) => $m->channel === 'email' ? $m->contact?->email : $m->contact?->phone),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'sent' => 'success', 'failed' => 'danger', 'queued' => 'warning', default => 'gray'
                })
                    ->description(fn (MarketingMessage $m) => $m->error ? mb_strimwidth($m->error, 0, 60, '…') : null),
                TextColumn::make('sent_at')->label('Sent')->dateTime('d M, g:i a')->placeholder('—')->sortable(),
                TextColumn::make('delivered_at')->label('Delivered')->dateTime('d M, g:i a')->placeholder('—')->visible(fn () => ! $email()),
                TextColumn::make('opened_at')->label('Opened')->dateTime('d M, g:i a')->placeholder('—')->sortable()->visible($email),
                TextColumn::make('clicked_at')->label('Clicked')->dateTime('d M, g:i a')->placeholder('—')->sortable(),
                TextColumn::make('unsubscribed_at')->label('Unsubscribed')->dateTime('d M')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options(['sent' => 'Sent', 'queued' => 'Waiting', 'failed' => 'Failed', 'skipped' => 'Skipped']),
                TernaryFilter::make('opened')->label('Opened')->visible($email)
                    ->queries(true: fn (Builder $query) => $query->whereNotNull('opened_at'), false: fn (Builder $query) => $query->where('status', 'sent')->whereNull('opened_at')),
                TernaryFilter::make('clicked')->label('Clicked')
                    ->queries(true: fn (Builder $query) => $query->whereNotNull('clicked_at'), false: fn (Builder $query) => $query->where('status', 'sent')->whereNull('clicked_at')),
            ])
            ->headerActions([
                Action::make('export')->label('Download CSV')->icon('heroicon-o-arrow-down-tray')->color('gray')
                    ->action(fn () => response()->streamDownload(function () {
                        $out = fopen('php://output', 'w');
                        fputcsv($out, ['Name', 'Phone', 'E-mail', 'Status', 'Sent', 'Opened', 'Clicked', 'Unsubscribed']);
                        $this->getOwnerRecord()->messages()->with('contact')->orderBy('id')->chunk(500, function ($rows) use ($out) {
                            foreach ($rows as $m) {
                                fputcsv($out, [$m->contact?->name, $m->contact?->phone, $m->contact?->email, $m->status, $m->sent_at, $m->opened_at, $m->clicked_at, $m->unsubscribed_at]);
                            }
                        });
                        fclose($out);
                    }, 'recipients-'.$this->getOwnerRecord()->id.'.csv')),
            ])
            ->defaultSort('id')
            ->paginated([25, 50, 100]);
    }
}
