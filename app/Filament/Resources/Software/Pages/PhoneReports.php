<?php

namespace App\Filament\Resources\Software\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;

/** Mobile Shop Manager: phones that shops reported stolen, and who says that a report is wrong. Shops see the IMEI and the day only, after a yes here. */
class PhoneReports extends ProjectPage
{
    public const NAMES = ['waiting' => 'Waits', 'approved' => 'Shown to shops', 'refused' => 'Not shown', 'withdrawn' => 'Taken back by the shop', 'accepted' => 'Accepted'];

    protected static ?string $section = 'phone-reports';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shield-exclamation';

    protected static ?string $navigationLabel = 'Phone reports';

    protected static ?string $title = 'Phones reported stolen';

    protected string $view = 'filament.pages.software.gadget.reports';

    protected function getViewData(): array
    {
        $answer = $this->ask('reports');

        return ['problem' => $answer === null ? $this->problem : null, 'reports' => $answer['reports'] ?? [], 'objections' => $answer['objections'] ?? []];
    }

    public function copyAction(): Action
    {
        return Action::make('copy')->label('See the GD')->color('gray')->size('sm')->modalHeading('Copy of the GD')->modalSubmitAction(false)->modalCancelActionLabel('Close')
            ->modalContent(fn (array $arguments) => view('filament.pages.software.gadget.copy', ['picture' => $this->ask('reports/copy', ['id' => (int) $arguments['id']])['picture'] ?? null, 'problem' => $this->problem]));
    }

    public function approveAction(): Action
    {
        return $this->decide('approve', 'Show it to shops', 'reports/decide', true)->modalDescription('Compare the IMEI and the GD number with the copy first. Every shop that scans this IMEI is warned.');
    }

    public function refuseAction(): Action
    {
        return $this->decide('refuse', 'Do not show it', 'reports/decide', false)->color('gray');
    }

    public function acceptAction(): Action
    {
        return $this->decide('accept', 'Accept: take the report down', 'reports/objection', true);
    }

    public function dismissAction(): Action
    {
        return $this->decide('dismiss', 'The report stays', 'reports/objection', false)->color('gray');
    }

    private function decide(string $name, string $label, string $path, bool $yes): Action
    {
        return self::withReason(Action::make($name)->label($label)->size('sm'),
            fn (array $arguments, array $data) => $this->tell($path, ['id' => (int) $arguments['id'], 'yes' => $yes, 'by' => $data['by']], $data['reason'], $arguments['number'] ?? null, 'Saved'),
            [TextInput::make('by')->label('Decided by')->default(fn (): string => (string) auth()->user()->name)->required()->maxLength(120)]);
    }
}
