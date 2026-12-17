<?php

namespace App\Filament\Pages\Settings;

use App\Mail\AdminNotification;
use App\Services\MailServer;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Settings → E-mail: the site's own mail server (like WordPress's SMTP mailer), a spam check of the domain's
 * DNS records, and who gets admin notifications.
 */
class MailSettings extends SettingsPage
{
    protected static ?string $navigationParentItem = 'Settings';

    protected static string|\UnitEnum|null $navigationGroup = 'Outreach';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-envelope';

    protected static ?string $navigationLabel = 'E-mail';

    protected static ?string $title = 'E-mail';

    protected static ?int $navigationSort = 61;

    public static function group(): string
    {
        return 'mail';
    }

    protected function fields(): array
    {
        $smtp = fn ($get) => $get('mailer') === 'smtp';
        $saved = (bool) setting('mail.smtp_password_enc');

        return [
            Section::make('Mail server')
                ->description('Every e-mail the site sends (orders, licenses, campaigns, notifications) goes out through this. Use your own mailbox, e.g. hello@geckox.net on Hostinger, so e-mails come from your address and reach the inbox.')
                ->schema([
                    ToggleButtons::make('mailer')->label('Send e-mails through')->inline()->live()->default('env')
                        ->options(['smtp' => 'My own mailbox (SMTP)', 'env' => 'Hosting default (.env file)']),
                    Grid::make(['default' => 1, 'md' => 3])->visible($smtp)->schema([
                        TextInput::make('smtp_host')->label('SMTP server')->placeholder(MailServer::HOSTINGER['host'])->required($smtp)
                            ->helperText('Hostinger: smtp.hostinger.com'),
                        Select::make('smtp_encryption')->label('Security')->options(MailServer::ENCRYPTIONS)->default('ssl')->native(false)->selectablePlaceholder(false),
                        TextInput::make('smtp_port')->label('Port')->numeric()->placeholder('465')->helperText('465 for SSL, 587 for STARTTLS'),
                        TextInput::make('smtp_username')->label('Mailbox (login)')->email()->required($smtp)->placeholder('hello@geckox.net'),
                        TextInput::make('smtp_password')->label('Mailbox password')->password()->revealable()
                            ->dehydrated(fn ($state) => filled($state))->required(fn ($get) => $get('mailer') === 'smtp' && ! $saved)
                            ->placeholder($saved ? 'Saved — leave empty to keep' : 'The mailbox password'),
                        TextInput::make('dkim_selector')->label('DKIM selector (optional)')->placeholder('hostingermail1')
                            ->helperText('Only if your provider uses its own name.'),
                        TextInput::make('from_address')->label('From address')->email()->placeholder('Same as the mailbox')
                            ->helperText('Best: the same mailbox, or an alias of it.'),
                        TextInput::make('from_name')->label('From name')->placeholder((string) config('app.name')),
                    ]),
                ]),
            Section::make('Spam check')
                ->description('Inboxes check these DNS records before they trust your e-mails. Add any record marked missing in hPanel → Domains → DNS / Nameservers, then press "Check again". DNS changes can take up to a few hours.')
                ->schema([
                    View::make('filament.mail-deliverability')->viewData(fn () => ['rows' => app(MailServer::class)->check(), 'domain' => MailServer::domain()]),
                    Actions::make([
                        Action::make('recheck')->label('Check again')->icon('heroicon-o-arrow-path')->color('gray')->link()
                            ->action(fn () => app(MailServer::class)->check(null, true)),
                    ]),
                ]),
            Section::make('Admin notifications')->schema([
                TextInput::make('admin_email')->label('Send notifications to')->email(),
                Toggle::make('notify_leads')->label('Email me new enquiries'),
                Toggle::make('notify_orders')->label('Email me paid orders and manual payments'),
            ]),
        ];
    }

    protected function mutateBeforeSave(array $data): array
    {
        if (filled($data['smtp_password'] ?? null)) {
            $data['smtp_password_enc'] = Crypt::encryptString((string) $data['smtp_password']);
        }
        unset($data['smtp_password']);

        return $data;
    }

    public function save(): void
    {
        parent::save();
        MailServer::refresh();
        app(MailServer::class)->check(null, true);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test')->label('Send test e-mail')->icon('heroicon-o-paper-airplane')->color('gray')
                ->schema([TextInput::make('to')->label('Send to')->email()->required()->default(fn () => setting('mail.admin_email') ?: auth()->user()?->email)
                    ->helperText('Tip: send to a Gmail address and check that it lands in the inbox, not spam.')])
                ->action(function (array $data) {
                    MailServer::refresh();
                    try {
                        Mail::to($data['to'])->send(new AdminNotification('Test email', ['Status' => 'E-mail is working.', 'Sent through' => config('mail.mailers.'.config('mail.default').'.host') ?: config('mail.default')]));
                        Notification::make()->title('Sent to '.$data['to'])->success()->send();
                    } catch (Throwable $e) {
                        Notification::make()->title('E-mail failed')->body(mb_substr($e->getMessage(), 0, 300))->danger()->persistent()->send();
                    }
                }),
        ];
    }
}
