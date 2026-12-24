<?php

namespace App\Filament\Resources\Software\Pages;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;

/** Settings of Diagnostic & Clinic, kept in the tool. The dated rules of the country have a page of their own (CountryRules), and so do the prices (PriceTable). */
final class DiagnosticSettingsForm
{
    /** The keys are those of the tool (App\Support\Catalogue there). */
    private const DEPTS = ['hematology' => 'Haematology', 'biochemistry' => 'Biochemistry', 'immunology' => 'Immunology and hormones', 'serology' => 'Serology', 'clinical' => 'Clinical pathology', 'microbiology' => 'Microbiology', 'histology' => 'Histology and cytology'];

    private const SPECIMENS = ['blood' => 'Blood', 'urine' => 'Urine', 'stool' => 'Stool', 'sputum' => 'Sputum', 'swab' => 'Swab', 'tissue' => 'Tissue', 'fluid' => 'Fluid', 'semen' => 'Semen'];

    private const TUBES = ['lavender' => 'EDTA', 'red' => 'Plain', 'yellow' => 'Gel / SST', 'blue' => 'Citrate', 'grey' => 'Fluoride', 'green' => 'Heparin'];

    /** @return list<Component> */
    public static function components(): array
    {
        return [
            Section::make('Support')->schema([
                TextInput::make('support_phone')->label('Phone of the support')->tel()->maxLength(20)->regex('/^\+?[0-9 -]{6,20}$/')->helperText('Shown to centres. Empty: no number is shown. Never put the general number of GeckoX here.'),
            ]),
            Section::make('Formulas')->description('What the tool works out from other results. The formula itself is in the code; write here where it comes from and which qualified person approved it.')->schema([
                Repeater::make('formulas')->hiddenLabel()->addable(false)->deletable(false)->reorderable(false)->columns(3)->itemLabel(fn (array $state): string => ($state['name'] ?? '').', version '.($state['version'] ?? ''))->collapsed()->schema([
                    Hidden::make('key'), Hidden::make('name'), Hidden::make('version'), TextInput::make('source')->maxLength(300), TextInput::make('approved_by')->maxLength(200), DatePicker::make('approved_on')->format('Y-m-d')->maxDate(now()),
                ]),
            ]),
            Section::make('Tests added to the list')->description('The built-in list is not shown here. A centre picks from both. Never put a normal range here: every centre sets its own, for its own machine and method.')->collapsed()->schema([
                Repeater::make('tests')->hiddenLabel()->columns(4)->addActionLabel('Add a test')->reorderable(false)->collapsed()->itemLabel(fn (array $state): ?string => $state['name'] ?? null)->schema([
                    TextInput::make('code')->required()->regex('/^[a-z0-9-]{2,20}$/')->distinct(), TextInput::make('name')->required()->maxLength(120)->columnSpan(2), Select::make('dept')->label('Department')->options(self::DEPTS)->required(),
                    Select::make('specimen')->options(self::SPECIMENS)->required(), Select::make('tube')->options(self::TUBES)->helperText('Empty when no tube is used'), TextInput::make('minutes')->label('Usual minutes')->integer()->minValue(1)->required(),
                    Repeater::make('fields')->label('Results')->columns(6)->columnSpanFull()->minItems(1)->addActionLabel('Add a result')->schema([
                        TextInput::make('code')->required()->regex('/^[A-Za-z0-9_-]{1,20}$/'), TextInput::make('name')->required()->maxLength(120), TextInput::make('unit')->maxLength(30),
                        Select::make('kind')->options(['number' => 'Number', 'text' => 'Text', 'choice' => 'Choice'])->default('number')->required()->selectablePlaceholder(false)->live(),
                        TextInput::make('decimals')->integer()->minValue(0)->maxValue(4)->visible(fn (Get $get): bool => $get('kind') === 'number'), TagsInput::make('choices')->visible(fn (Get $get): bool => $get('kind') === 'choice'),
                    ]),
                ]),
            ]),
            Section::make('Ready lists for machines')->description('Which code of a machine is which result. Take it from the manual of the machine and write which one. A centre still compares one tube by hand before it relies on the list.')->collapsed()->schema([
                Repeater::make('machines')->hiddenLabel()->columns(2)->addActionLabel('Add a machine')->reorderable(false)->collapsed()->itemLabel(fn (array $state): ?string => $state['name'] ?? null)->schema([
                    TextInput::make('name')->label('Maker and model')->required()->maxLength(120), TextInput::make('source')->label('From which manual')->required()->maxLength(300),
                    KeyValue::make('map')->label('Codes')->keyLabel('Code of the machine')->valueLabel('Our result code')->required()->columnSpanFull(),
                ]),
            ]),
        ];
    }

    /** @param array<string, mixed> $settings @return array<string, mixed> for the form */
    public static function state(array $settings): array
    {
        return array_intersect_key($settings, array_flip(['support_phone', 'formulas', 'tests', 'machines']));
    }

    /** @param array<string, mixed> $state @return array<string, mixed> what the tool keeps */
    public static function values(array $state): array
    {
        $filled = fn (array $row): array => array_filter($row, fn ($v) => $v !== null && $v !== '' && $v !== []);

        return [
            'support_phone' => filled($state['support_phone'] ?? null) ? $state['support_phone'] : null,
            'formulas' => array_map(fn (array $f): array => ['key' => $f['key'], 'source' => $f['source'] ?? null, 'approved_by' => $f['approved_by'] ?? null, 'approved_on' => $f['approved_on'] ?? null], array_values($state['formulas'] ?? [])),
            'tests' => array_map(fn (array $t): array => ['minutes' => (int) $t['minutes'], 'fields' => array_map(fn (array $f): array => isset($f['decimals']) ? ['decimals' => (int) $f['decimals']] + $filled($f) : $filled($f), array_values($t['fields']))] + $filled($t), array_values($state['tests'] ?? [])),
            'machines' => array_map(fn (array $m): array => ['name' => $m['name'], 'source' => $m['source'], 'map' => $m['map']], array_values($state['machines'] ?? [])),
        ];
    }
}
