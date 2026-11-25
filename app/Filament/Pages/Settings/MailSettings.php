<?php

namespace App\Filament\Pages\Settings;

use App\Mail\AdminNotification;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MailSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-bell-alert';

    protected static ?string $navigationLabel = 'Notifications';

    protected static ?string $title = 'Notifications';

    protected static ?int $navigationSort = 8;

    public static function group(): string
    {
        return 'mail';
    }

    protected function fields(): array
    {
        return [
            Section::make()->description('Outgoing email uses the SMTP account in the .env file (Hostinger email works).')->schema([
                TextInput::make('admin_email')->label('Send notifications to')->email(),
                Toggle::make('notify_leads')->label('Email me new enquiries'),
                Toggle::make('notify_orders')->label('Email me paid orders and manual payments'),
            ]),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test')->label('Send test email')->icon('heroicon-o-paper-airplane')->color('gray')->action(function () {
                try {
                    Mail::to(setting('mail.admin_email'))->send(new AdminNotification('Test email', ['Status' => 'Email is working.']));
                    Notification::make()->title('Sent to '.setting('mail.admin_email'))->success()->send();
                } catch (Throwable $e) {
                    Notification::make()->title('Email failed')->body($e->getMessage())->danger()->send();
                }
            }),
        ];
    }
}
