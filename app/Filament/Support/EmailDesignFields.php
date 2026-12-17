<?php

namespace App\Filament\Support;

use App\Services\Mail\EmailTemplateLibrary;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

/** "Design" and "Coupon" for campaign and automation e-mails: a ready-made template from Outreach → Email templates. */
class EmailDesignFields
{
    /** @return array<string, string> marketing templates, key => label */
    public static function options(): array
    {
        return collect(EmailTemplateLibrary::keys())->where('category', EmailTemplateLibrary::MARKETING)->map(fn ($t) => $t['label'])->all();
    }

    public static function make(): Grid
    {
        return Grid::make(2)->schema([
            Select::make('email_template')->label('Design')->options(static::options())->placeholder('Simple (just the message below)')->live()
                ->helperText('A ready-made light or dark design from Outreach → Email templates. The message below goes inside it.')
                ->afterStateUpdated(function (?string $state, Get $get, Set $set) {
                    // Picking a design fills an empty subject with the design's own.
                    foreach (['en', 'bn'] as $l) {
                        if ($state && blank($get("subject.$l"))) {
                            $set("subject.$l", EmailTemplateLibrary::design($state, $l)['subject']);
                        }
                    }
                }),
            TextInput::make('coupon_code')->label('Coupon code (optional)')->maxLength(40)
                ->helperText('Shown in a copy-friendly box ({coupon} in the text). Create it in Sales → Coupons first.'),
        ])->columnSpanFull();
    }
}
