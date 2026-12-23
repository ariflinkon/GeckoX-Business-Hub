<?php

namespace App\Filament\Resources\Software\Pages;

use App\Filament\Resources\Software\SoftwareResource;
use App\Services\OnlineTools;
use App\Services\ToolAdmin;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Carbon;
use RuntimeException;

/** What the pages of a product share. Only administrators open them. The numbers of an online tool live in the tool. */
abstract class ProjectPage extends Page
{
    use InteractsWithRecord, ShowsProject {
        ShowsProject::getBreadcrumbs insteadof InteractsWithRecord;
    }

    protected static string $resource = SoftwareResource::class;

    public const STATES = ['trial' => 'Trial', 'active' => 'Active', 'grace' => 'Grace', 'read_only' => 'Ended', 'suspended' => 'Suspended'];

    public const STEPS = ['transcribe' => 'Recording to text', 'photos' => 'Photo captions', 'extract' => 'Writing the log', 'translate' => 'Translation'];

    /** The page is only there for a tool that answers this (config/tools.php, "admin"). */
    protected static ?string $section = null;

    /** Why the tool gave nothing, while the page is drawn. */
    protected ?string $problem = null;

    public static function canAccess(array $parameters = []): bool
    {
        return parent::canAccess($parameters) && (static::$section === null || OnlineTools::answers(($parameters['record'] ?? null)?->license_product_code, static::$section));
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    /** The project's code on the License Panel and in config/tools.php. */
    protected function code(): string
    {
        return (string) $this->getRecord()->license_product_code;
    }

    /** Whether this project's tool answers one of the signed admin addresses (config/tools.php, "admin"). */
    protected function answers(string $section): bool
    {
        return OnlineTools::answers($this->code(), $section);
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

            return app(ToolAdmin::class)->read($this->code(), $path, $data);
        } catch (RuntimeException $e) {
            $this->problem = $e->getMessage();

            return null;
        }
    }

    /**
     * The same for a tool that puts its answer in "data".
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    protected function data(string $path, array $data = []): ?array
    {
        return $this->ask($path, $data)['data'] ?? null;
    }

    /**
     * Changes something in the tool and says how it went.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>|null  $details  what the audit log keeps when $data holds a file or a key
     * @return array<string, mixed>|null
     */
    protected function tell(string $path, array $data, string $reason, ?string $subject, string $done, ?array $details = null): ?array
    {
        try {
            $answer = app(ToolAdmin::class)->change(auth()->user(), $this->code(), $path, $data, $reason, $subject, details: $details);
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

    /** Dhaka time, for a time that a tool sends in UTC. */
    public static function time(?string $time): string
    {
        return $time === null ? 'Never' : Carbon::parse($time, 'UTC')->timezone('Asia/Dhaka')->format('d M Y, H:i');
    }

    /** @param array{used: int, limit: int|null} $line */
    public static function usage(array $line): string
    {
        return number_format($line['used']).' / '.($line['limit'] === null ? 'no limit' : number_format($line['limit']));
    }
}
