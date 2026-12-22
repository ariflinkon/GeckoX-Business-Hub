<?php

namespace App\Filament\Pages\SiteLog;

use App\Services\ToolAdmin;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use RuntimeException;
use UnitEnum;

/** Catalog → Site Log: what the screens share. Only administrators open them. The numbers live in the tool. */
abstract class SiteLogPage extends Page
{
    public const CODE = 'geckox-sitelog';

    public const STATES = ['trial' => 'Trial', 'active' => 'Active', 'grace' => 'Grace', 'read_only' => 'Ended', 'suspended' => 'Suspended'];

    public const STEPS = ['transcribe' => 'Recording to text', 'photos' => 'Photo captions', 'extract' => 'Writing the log', 'translate' => 'Translation'];

    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?string $navigationParentItem = 'Site Log';

    /** Why the tool gave nothing, while the page is drawn. */
    protected ?string $problem = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    /**
     * Reads from the tool, or remembers why it could not.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    protected function ask(string $path, array $data = []): ?array
    {
        try {
            $this->problem = null;

            return app(ToolAdmin::class)->read(self::CODE, $path, $data);
        } catch (RuntimeException $e) {
            $this->problem = $e->getMessage();

            return null;
        }
    }

    /**
     * Changes something in the tool and says how it went.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    protected function tell(string $path, array $data, string $reason, ?string $subject, string $done): ?array
    {
        try {
            $answer = app(ToolAdmin::class)->change(auth()->user(), self::CODE, $path, $data, $reason, $subject);
        } catch (RuntimeException $e) {
            Notification::make()->title('Not done')->body($e->getMessage() === ToolAdmin::SILENT ? 'The tool did not answer. Check whether the change was made before you try again.' : $e->getMessage())->danger()->persistent()->send();

            return null;
        }
        Notification::make()->title($done)->success()->send();

        return $answer;
    }

    public static function reason(): TextInput
    {
        return TextInput::make('reason')->label('Reason')->helperText('Kept in the audit log with your name.')->required()->minLength(3)->maxLength(300);
    }

    /** A button that asks for a reason first. */
    protected static function withReason(Action $action, Closure $work, array $fields = []): Action
    {
        return $action->schema([...$fields, self::reason()])->modalWidth('md')->action($work);
    }

    /** @param array{used: int, limit: int|null} $line */
    public static function usage(array $line): string
    {
        return number_format($line['used']).' / '.($line['limit'] === null ? 'no limit' : number_format($line['limit']));
    }
}
