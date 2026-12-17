<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\Fields;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Str;

/** Which extra questions the checkout asks (business name, website, VAT number…), and the payment trust note. */
class CheckoutSettings extends SettingsPage
{
    protected static string|\UnitEnum|null $navigationGroup = 'Sales & Orders';

    protected static ?string $navigationParentItem = 'Payments';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'Checkout form';

    protected static ?string $title = 'Checkout form';

    protected static ?int $navigationSort = 6;

    public static function group(): string
    {
        return 'checkout';
    }

    protected function fields(): array
    {
        return [
            Section::make('Extra questions at checkout')
                ->description('Name, mobile, e-mail and password are always asked. Turn on the questions you need, mark the ones that must be answered, and drag to reorder. Answers show on the order in the admin and in the order e-mail to you.')
                ->schema([
                    Fields::text('title', 'Heading above these questions'),
                    Toggle::make('collapsed')->label('Fold the optional questions behind "Add business details"')
                        ->helperText('Keeps the form short. Required questions always show.'),
                    Repeater::make('fields')->hiddenLabel()->reorderable()->collapsible()->collapsed()->cloneable()
                        ->itemLabel(fn (array $state) => trim(($state['label']['en'] ?? 'Question').' · '.($state['type'] ?? 'text')
                            .(($state['enabled'] ?? false) ? '' : ' · off').(($state['required'] ?? false) ? ' · required' : '')))
                        ->schema([
                            Grid::make(4)->schema([
                                Toggle::make('enabled')->label('Show')->default(true)->inline(false),
                                Toggle::make('required')->label('Must answer')->inline(false),
                                Select::make('type')->options(['text' => 'Short text', 'textarea' => 'Long text', 'url' => 'Website address', 'tel' => 'Phone number', 'email' => 'E-mail', 'number' => 'Number', 'select' => 'Choose from a list'])
                                    ->default('text')->required()->native(false)->live(),
                                Select::make('for')->label('Ask for')->options(['all' => 'Everything', 'software' => 'Software only', 'packages' => 'Service packages only'])->default('all')->native(false),
                            ]),
                            Fields::text('label', 'Question', true),
                            Fields::text('placeholder', 'Example answer (grey hint)'),
                            Grid::make(2)->schema([
                                Textarea::make('options.en')->label('Choices · English (one per line)')->rows(4),
                                Textarea::make('options.bn')->label('Choices · বাংলা (same order)')->rows(4),
                            ])->visible(fn (Get $get) => $get('type') === 'select'),
                            Grid::make(2)->schema([
                                TextInput::make('key')->label('Field code')->helperText('Made from the English question. "company" and "domain" fill the order\'s business name and website.')
                                    ->alphaDash()->maxLength(40),
                                Toggle::make('wide')->label('Full width')->inline(false),
                            ]),
                        ])->addActionLabel('Add a question')->defaultItems(0)->columnSpanFull(),
                ]),
            Section::make('Payment trust note')->description('Shown under the EPS option at checkout.')->schema([
                Fields::textarea('eps_trust', 'Note', false, 3),
            ]),
        ];
    }

    protected function mutateBeforeSave(array $data): array
    {
        $seen = [];
        foreach ($data['fields'] ?? [] as $i => $f) {
            $key = Str::slug((string) ($f['key'] ?? '') ?: (string) ($f['label']['en'] ?? 'field'), '_') ?: 'field';
            while (in_array($key, $seen, true)) {
                $key .= '_2';
            }
            $seen[] = $key;
            $data['fields'][$i]['key'] = mb_substr($key, 0, 40);
        }
        $data['fields'] = array_values($data['fields'] ?? []);

        return $data;
    }
}
