<?php

namespace App\Filament\Resources\Contacts;

use App\Models\Contact;
use App\Services\Marketing\Contacts;
use BackedEnum;
use Filament\Actions;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use UnitEnum;

/** Everyone the business can reach, from accounts, orders, the newsletter, enquiries and carts. */
class ContactResource extends Resource
{
    protected static ?string $model = Contact::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static string|UnitEnum|null $navigationGroup = 'Outreach Hub';

    protected static ?int $navigationSort = 25;

    protected static ?string $recordTitleAttribute = 'email';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columnSpanFull()->schema([
                Grid::make(2)->schema([
                    TextInput::make('name')->label('Name (the person)')->maxLength(120),
                    TextInput::make('company')->label('Business name')->maxLength(190),
                ]),
                Grid::make(2)->schema([
                    TextInput::make('email')->email()->unique(ignoreRecord: true)->dehydrateStateUsing(fn ($state) => $state ? strtolower(trim($state)) : null),
                    TextInput::make('phone')->tel()->maxLength(30),
                ]),
                Grid::make(3)->schema([
                    Select::make('locale')->label('Language')->options(['bn' => 'বাংলা', 'en' => 'English'])->default('bn')->required(),
                    TagsInput::make('tags')->suggestions(fn () => array_values(Contact::allTags()))->columnSpan(2),
                ]),
                Grid::make(2)->schema([
                    Toggle::make('email_opt_in')->label('Agreed to get offers and news')
                        ->helperText('Only switch on when the person agreed (form, order, in person).'),
                    Toggle::make('unsubscribed')->label('Unsubscribed')->dehydrated(false)
                        ->afterStateHydrated(fn ($component, ?Contact $record) => $component->state((bool) $record?->unsubscribed_at))
                        ->helperText('Unsubscribed people never get marketing.'),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Contact')->state(fn (Contact $c) => $c->name ?: ($c->email ?: $c->phone))
                    ->description(fn (Contact $c) => trim(($c->company ? $c->company.' · ' : '').($c->name ? trim(($c->email ?: '').($c->email && $c->phone ? ' · ' : '').($c->phone ?: '')) : ($c->email ? (string) $c->phone : ''))) ?: null)
                    ->searchable(['name', 'company', 'email', 'phone']),
                TextColumn::make('sources')->label('From')->badge()->formatStateUsing(fn (string $state) => Contact::SOURCES[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'customer' => 'success', 'subscriber' => 'info', 'lead' => 'warning', 'cart' => 'danger', default => 'gray'
                    }),
                TextColumn::make('tags')->badge()->color('gray')->placeholder('—')->toggleable(),
                TextColumn::make('consent')->label('Marketing')->badge()->state(fn (Contact $c) => $c->unsubscribed_at ? 'Unsubscribed' : ($c->email_opt_in ? 'Opted in' : ($c->orders_count ? 'Customer' : 'Not asked')))
                    ->color(fn (string $state) => match ($state) {
                        'Opted in' => 'success', 'Customer' => 'info', 'Unsubscribed' => 'danger', default => 'gray'
                    }),
                TextColumn::make('orders_count')->label('Orders')->sortable()->alignEnd(),
                TextColumn::make('total_spent')->label('Spent')->money('BDT')->sortable()->alignEnd(),
                TextColumn::make('last_order_at')->label('Last order')->since()->sortable()->placeholder('—')->toggleable(),
                TextColumn::make('locale')->label('Lang')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Added')->date('d M Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('source')->label('From')->options(Contact::SOURCES)
                    ->query(fn (Builder $q, array $data) => $data['value'] ? $q->whereJsonContains('sources', $data['value']) : $q),
                SelectFilter::make('tag')->options(fn () => Contact::allTags())
                    ->query(fn (Builder $q, array $data) => $data['value'] ? $q->whereJsonContains('tags', $data['value']) : $q),
                TernaryFilter::make('email_opt_in')->label('Opted in'),
                TernaryFilter::make('customer')->label('Has bought')->queries(true: fn ($query) => $query->where('orders_count', '>', 0), false: fn ($query) => $query->where('orders_count', 0)),
                TernaryFilter::make('unsubscribed')->label('Unsubscribed')->queries(true: fn ($query) => $query->whereNotNull('unsubscribed_at'), false: fn ($query) => $query->whereNull('unsubscribed_at')),
            ])
            ->recordActions([Actions\EditAction::make()])
            ->toolbarActions([
                BulkAction::make('tag')->label('Add tag')->icon('heroicon-o-tag')
                    ->schema([TagsInput::make('tags')->required()->suggestions(fn () => array_values(Contact::allTags()))])
                    ->action(fn (Collection $records, array $data) => $records->each(function (Contact $c) use ($data) {
                        $c->addTags($data['tags']);
                        $c->save();
                    }))->deselectRecordsAfterCompletion(),
                BulkAction::make('untag')->label('Remove tag')->icon('heroicon-o-x-mark')->color('gray')
                    ->schema([Select::make('tag')->options(fn () => Contact::allTags())->required()])
                    ->action(fn (Collection $records, array $data) => $records->each(fn (Contact $c) => $c->forceFill(['tags' => array_values(array_diff($c->tags ?? [], [$data['tag']]))])->save()))
                    ->deselectRecordsAfterCompletion(),
                BulkAction::make('unsubscribe')->label('Unsubscribe')->icon('heroicon-o-no-symbol')->color('danger')->requiresConfirmation()
                    ->action(fn (Collection $records, Contacts $contacts) => $records->each(fn (Contact $c) => $contacts->unsubscribe($c)))
                    ->deselectRecordsAfterCompletion(),
                Actions\DeleteBulkAction::make(),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No contacts yet')
            ->emptyStateDescription('Press "Build list from existing data" to add your customers, subscribers and enquiries. New ones are added by themselves.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListContacts::route('/'),
            'create' => Pages\CreateContact::route('/create'),
            'edit' => Pages\EditContact::route('/{record}/edit'),
        ];
    }
}
