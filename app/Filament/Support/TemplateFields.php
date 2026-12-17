<?php

namespace App\Filament\Support;

use App\Models\EmailTemplate;
use App\Models\MessageTemplate;
use App\Services\Mail\EmailTemplateLibrary;
use App\Services\Templates\TemplateCatalog;
use App\Support\SmsText;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

/**
 * "Template" and "Coupon" for campaigns and automations on every channel: any template from Outreach → Templates
 * (built-in or own) for the chosen channel. E-mail: the message written in the campaign goes inside the design.
 * SMS / WhatsApp: the template's text is sent unless the campaign has its own text.
 */
class TemplateFields
{
    /** Account-security and order e-mails need blocks only the site builds, so they are not offered for campaigns. */
    public const EMAIL_EXCEPT = ['verify_email', 'password_reset', 'order_completed', 'account_welcome'];

    /** @return array<string, array<string, string>> grouped by category */
    public static function options(?string $channel): array
    {
        $channel = isset(TemplateCatalog::CHANNELS[(string) $channel]) ? $channel : 'email';

        // Once per request and channel: the list columns ask for every row.
        return once(fn () => MessageTemplate::options($channel, null, $channel === 'email' ? self::EMAIL_EXCEPT : []));
    }

    /** The template picker and coupon, for the record's channel (a field named "channel" in the same form). */
    public static function make(): Grid
    {
        return Grid::make(2)->schema([
            Select::make('template')->label('Template')->searchable()->live()
                ->options(fn (Get $get) => self::options($get('channel')))
                ->placeholder(fn (Get $get) => $get('channel') === 'email' ? 'Simple (just the message below)' : 'None: write the text below')
                ->helperText(fn (Get $get) => $get('channel') === 'email'
                    ? 'A design from Outreach → Templates → Email. The message below goes inside it.'
                    : 'A text from Outreach → Templates. It is sent as it is unless you write your own text below.')
                ->afterStateUpdated(function (?string $state, Get $get, Set $set) {
                    // Picking an e-mail design fills an empty subject with the design's own.
                    if (! $state || $get('channel') !== 'email') {
                        return;
                    }
                    $own = EmailTemplate::query()->where('key', $state)->first();
                    foreach (['en', 'bn'] as $l) {
                        if (blank($get("subject.$l"))) {
                            $set("subject.$l", trim((string) ($own?->subject[$l] ?? '')) ?: EmailTemplateLibrary::design($state, $l)['subject']);
                        }
                    }
                }),
            TextInput::make('coupon_code')->label('Coupon code (optional)')->maxLength(40)
                ->helperText('Shown in a copy-friendly box in e-mails and as {coupon} in every text. Create it in Outreach → Coupons first.'),
        ])->columnSpanFull();
    }

    /**
     * Own SMS / WhatsApp text, both languages, optional when a template is picked. SMS show a live character and
     * SMS-part counter.
     */
    public static function text(string $label = 'Own text'): Grid
    {
        $field = fn (string $locale, string $lang) => Textarea::make("sms_text.$locale")->label("$label · $lang")->rows(4)
            ->required(fn (Get $get) => $locale === 'en' && blank($get('template')))
            ->live(debounce: 400)
            ->hint(fn (Get $get, ?string $state) => $get('channel') === 'sms' ? SmsText::counter($state) : null)
            ->hintColor(fn (Get $get, ?string $state) => $get('channel') === 'sms' && ! SmsText::analyze((string) $state)['single'] ? 'warning' : 'gray');

        return Grid::make(2)->schema([
            $field('en', 'English'),
            $field('bn', 'বাংলা'),
            Text::make(fn (Get $get) => self::preview($get('channel'), $get('template')))->columnSpanFull()
                ->visible(fn (Get $get) => filled($get('template'))),
        ])->columnSpanFull();
    }

    /** "Template text: …" under the own text, so the admin sees what goes out when the box is empty. */
    public static function preview(?string $channel, ?string $key): string
    {
        $channel = in_array($channel, ['sms', 'whatsapp'], true) ? $channel : 'sms';
        $en = MessageTemplate::textFor($channel, $key, 'en');
        $bn = MessageTemplate::textFor($channel, $key, 'bn');

        return $en === '' && $bn === '' ? 'This template is switched off or empty.' : 'Template text (sent when the boxes above are empty): '.$en.($bn !== '' ? ' · '.$bn : '');
    }
}
