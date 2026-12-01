<?php

namespace App\Filament\Pages\Settings;

use App\Services\SocialLogin;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Crypt;

class AuthSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-finger-print';

    protected static ?string $navigationLabel = 'Sign-in';

    protected static ?string $title = 'Customer sign-in';

    protected static ?int $navigationSort = 8;

    public static function group(): string
    {
        return 'auth';
    }

    protected function fields(): array
    {
        $section = function (string $p, string $label, string $help) {
            $saved = (bool) setting("auth.{$p}_secret_enc") || (bool) config("services.$p.client_secret");

            return Section::make($label)->description($help)->schema([
                Toggle::make("{$p}_enabled")->label('Show “Continue with '.$label.'”'),
                Grid::make(2)->schema([
                    TextInput::make("{$p}_client_id")->label($p === 'google' ? 'Client ID' : 'App ID'),
                    TextInput::make("{$p}_secret")->label($p === 'google' ? 'Client secret' : 'App secret')->password()->revealable()
                        ->dehydrated(fn ($state) => filled($state))->placeholder($saved ? 'Saved — leave empty to keep' : 'Paste the secret'),
                ]),
                TextInput::make("{$p}_callback")->label('Redirect / callback URL (paste this there)')->afterStateHydrated(fn ($component) => $component->state(SocialLogin::callbackUrl($p)))
                    ->readOnly()->dehydrated(false)->copyable(),
            ]);
        };

        return [
            $section('google', 'Google', 'Google Cloud Console → APIs & Services → Credentials → Create OAuth client ID (Web application). Add the callback URL below under “Authorised redirect URIs”.'),
            $section('facebook', 'Facebook', 'developers.facebook.com → My Apps → Create app → Facebook Login → Settings. Add the callback URL below under “Valid OAuth Redirect URIs”, and ask for the email permission.'),
        ];
    }

    protected function mutateBeforeSave(array $data): array
    {
        foreach (SocialLogin::PROVIDERS as $p) {
            if (filled($data["{$p}_secret"] ?? null)) {
                $data["{$p}_secret_enc"] = Crypt::encryptString(trim((string) $data["{$p}_secret"]));
            }
            unset($data["{$p}_secret"], $data["{$p}_callback"]);
        }

        return $data;
    }
}
