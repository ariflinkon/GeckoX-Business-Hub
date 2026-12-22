<?php

namespace Tests\Feature;

use App\Filament\Resources\Software\Pages\AiLog;
use App\Filament\Resources\Software\Pages\Customers;
use App\Filament\Resources\Software\Pages\EditProject;
use App\Filament\Resources\Software\Pages\History;
use App\Filament\Resources\Software\Pages\Overview;
use App\Filament\Resources\Software\Pages\Releases;
use App\Filament\Resources\Software\Pages\Settings;
use App\Models\AppRelease;
use App\Models\Product;
use App\Models\ToolAudit;
use App\Models\User;
use App\Services\OnlineTools;
use App\Services\ToolAdmin;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\GenerateSignedUploadUrl;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/** Products → Site Log. The answers in tests/Fixtures/site-log-admin.json were given by the tool itself. */
class SiteLogAdminTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = [Overview::class, Customers::class, EditProject::class, AiLog::class, Releases::class, Settings::class, History::class];

    private User $admin;

    private Product $product;

    /** @var array<string, array<string, mixed>> */
    private array $answers;

    protected function setUp(): void
    {
        parent::setUp();
        config(['tools.geckox-sitelog.url' => 'https://geckox.test/sitelog', 'tools.geckox-sitelog.secret' => 'log-secret']);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->product = Product::where('license_product_code', 'geckox-sitelog')->firstOrFail();
        $this->answers = json_decode((string) file_get_contents(base_path('tests/Fixtures/site-log-admin.json')), true);
    }

    private function open(string $page): Testable
    {
        return Livewire::test($page, ['record' => $this->product->id]);
    }

    private function toolAnswers(array $more = []): void
    {
        Http::fake(function (Request $request) use ($more) {
            $path = str($request->url())->after('/sitelog/site/admin/')->toString();
            $answer = $more[$path] ?? $this->answers[$path] ?? ['ok' => true];

            return is_array($answer) ? Http::response($answer) : $answer;
        });
    }

    /** @return array<string, mixed> what was sent to one address of the tool the last time */
    private function sent(string $path): array
    {
        $found = Http::recorded(fn (Request $r) => str_ends_with($r->url(), "/site/admin/$path"))->last();
        $this->assertNotNull($found, "Nothing was sent to $path.");
        $request = $found[0];
        $this->assertSame(OnlineTools::signature('log-secret', 'site-to-tool', "/site/admin/$path", $request->header('X-GX-Timestamp')[0], $request->body()), $request->header('X-GX-Signature')[0]);

        return json_decode($request->body(), true);
    }

    public function test_only_administrators_get_in(): void
    {
        $this->toolAnswers();
        foreach (self::PAGES as $page) {
            $this->get($page::getUrl(['record' => $this->product]))->assertOk();
        }
        foreach (['editor', 'customer'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            foreach (self::PAGES as $page) {
                $this->get($page::getUrl(['record' => $this->product]))->assertForbidden();
            }
        }
        $this->expectExceptionMessage('');
        app(ToolAdmin::class)->change(User::factory()->create(['role' => 'editor']), 'geckox-sitelog', 'customer/suspend', [], 'A reason');
    }

    public function test_overview_shows_live_numbers_and_opens_filtered_lists(): void
    {
        $this->toolAnswers();
        $this->open(Overview::class)->assertSee('AI cost')->assertSee('Official PDFs')->assertSee('Oldest waiting job')
            ->assertSee(e(Customers::getUrl(['record' => $this->product, 'filters' => ['state' => ['value' => 'grace']]])), false)->assertDontSee('log-secret');
        Livewire::withQueryParams(['filters' => ['state' => ['value' => 'grace']]])->test(Customers::class, ['record' => $this->product->id]);
        $this->assertSame('grace', $this->sent('customers')['state']);
    }

    public function test_a_silent_tool_is_said_so_and_no_old_numbers_are_shown(): void
    {
        $this->toolAnswers();
        $this->open(Customers::class)->assertSee('মেসার্স নির্মাণ ট্রেডার্স');
        Http::swap(new Factory);
        Http::fake(fn () => throw new ConnectionException('timeout'));
        foreach ([Overview::class, Customers::class, AiLog::class, Settings::class] as $page) {
            $this->open($page)->assertOk()->assertSee('The tool does not answer right now')->assertDontSee('মেসার্স নির্মাণ ট্রেডার্স');
        }
        config(['tools.geckox-sitelog.secret' => null]);
        $this->open(Overview::class)->assertSee('shared secret of this tool is not set');
    }

    public function test_a_change_needs_a_reason_and_is_written_down(): void
    {
        $this->toolAnswers();
        $id = $this->answers['customers']['items'][0]['id'];
        $this->open(Customers::class)->callTableAction('suspend', $id, ['reason' => ''])->assertHasTableActionErrors(['reason' => 'required']);
        $this->assertSame(0, ToolAudit::count());

        $this->open(Customers::class)->callTableAction('suspend', $id, ['reason' => 'Payment was reversed'])->assertHasNoTableActionErrors()->assertNotified('Customer suspended');
        $sent = $this->sent('customer/suspend');
        $this->assertSame([$id, true, $this->admin->id, 'Payment was reversed'], [$sent['company'], $sent['suspend'], $sent['admin'], $sent['reason']]);
        $this->assertTrue(str($sent['request'])->isUuid());
        $audit = ToolAudit::sole();
        $this->assertSame(['customer/suspend', $this->admin->id, 'Payment was reversed', 'ok', 'মেসার্স নির্মাণ ট্রেডার্স'], [$audit->action, $audit->user_id, $audit->reason, $audit->result, $audit->subject]);
        $this->open(History::class)->assertCanSeeTableRecords([$audit]);
    }

    public function test_extra_quota_devices_and_a_new_plan_check(): void
    {
        $this->toolAnswers();
        $one = $this->answers['customer'];
        $this->open(Customers::class)->callTableAction('extra', $one['id'], ['feature' => 'voice_seconds', 'amount' => 30, 'reason' => 'Lost recordings'])->assertHasNoTableActionErrors();
        $this->assertSame(['voice_seconds', 1800], [$this->sent('customer/extra')['feature'], $this->sent('customer/extra')['amount']]);
        $this->open(Customers::class)->callTableAction('release', $one['id'], ['device' => $one['devices'][0]['id'], 'reason' => 'Phone was stolen'])->assertHasNoTableActionErrors();
        $this->assertSame($one['devices'][0]['id'], $this->sent('customer/release-device')['device']);
        $this->open(Customers::class)->callTableAction('release', $one['id'], ['device' => 'something-else', 'reason' => 'Phone was stolen'])->assertHasTableActionErrors(['device']);
        $this->open(Customers::class)->callTableAction('recheck', $one['id'], ['reason' => 'Paid by bank'])->assertHasNoTableActionErrors();
        $this->assertSame(['customer/extra', 'customer/release-device', 'customer/recheck'], ToolAudit::orderBy('id')->pluck('action')->all());
        $this->open(Customers::class)->mountTableAction('details', $one['id'])->assertMountedActionModalSee(['Redmi Note 12', 'Voice minutes']);
    }

    public function test_logs_open_only_while_the_customer_allows_it(): void
    {
        $this->toolAnswers();
        $id = $this->answers['customers']['items'][0]['id'];
        $this->open(Customers::class)->assertDontSee('Last logs of')->callTableAction('logs', $id, ['reason' => 'They asked for help'])->assertSee('Last logs of')->assertSee('রড কম')->call('closeLogs')->assertDontSee('Last logs of');
        $this->assertSame('customer/logs', ToolAudit::sole()->action);

        $this->answers['customers']['items'][0]['support_until'] = null;
        $this->open(Customers::class)->assertTableActionHidden('logs', $id);
    }

    public function test_a_refusal_and_a_missing_answer_are_not_called_done(): void
    {
        $id = $this->answers['customers']['items'][0]['id'];
        $this->toolAnswers(['customer/recheck' => Http::response(['ok' => false, 'error' => ['code' => 'CONFLICT', 'message' => 'Already done.', 'details' => []]], 409), 'customer/suspend' => Http::response('', 502)]);
        $this->open(Customers::class)->callTableAction('recheck', $id, ['reason' => 'Paid by bank'])->assertNotified('Not done');
        $this->open(Customers::class)->callTableAction('suspend', $id, ['reason' => 'Payment was reversed'])->assertNotified('Not done');
        $this->assertSame(['refused', 'sent'], ToolAudit::orderBy('id')->pluck('result')->all());
    }

    public function test_ai_log_filters_retries_and_exports(): void
    {
        $this->toolAnswers();
        $failed = collect($this->answers['ai-runs']['items'])->firstWhere('status', 'failed');
        $done = collect($this->answers['ai-runs']['items'])->firstWhere('status', 'done');
        $page = $this->open(AiLog::class)->assertSee('TIMEOUT')->assertTableActionVisible('retry', $failed['id'])->assertTableActionHidden('retry', $done['id'])->filterTable('status', 'failed');
        $this->assertSame('failed', $this->sent('ai-runs')['status']);
        $page->callTableAction('retry', $failed['id'], ['reason' => 'Provider was down'])->assertHasNoTableActionErrors();
        $this->assertSame($failed['id'], $this->sent('ai-runs/retry')['run']);
        $csv = base64_decode($this->open(AiLog::class)->callAction('export')->assertFileDownloaded()->effects['download']['content']);
        $this->assertStringContainsString('TIMEOUT', $csv);
        $this->assertCount(count($this->answers['ai-runs']['items']) + 1, array_filter(explode("\n", $csv)));
    }

    public function test_settings_are_saved_whole_and_keys_are_never_shown(): void
    {
        $this->toolAnswers(['settings/save' => $this->answers['settings'], 'settings/test' => ['ok' => true, 'works' => false, 'reason' => 'KEY', 'milliseconds' => 3]]);
        $page = $this->open(Settings::class)->assertSee('Provider keys')->assertSee('missing')
            ->assertSee('Packages with voice and photo AI')
            ->fillForm(['ai_plans' => ['pro', 'business'], 'ai_text' => false, 'ai_budget_day_usd' => 25, 'ai_steps.translate.model' => 'gemini-3.8-flash', 'notice.text_bn' => 'আজ রাতে কাজ চলবে', 'notice.text_en' => 'Work tonight'])
            ->callAction('save', ['reason' => 'More customers'])->assertHasNoActionErrors()->assertNotified('Saved');
        $sent = $this->sent('settings/save')['settings'];
        $before = $this->answers['settings']['settings'];
        $this->assertEquals([25, 'gemini-3.8-flash', $before['ai_prices'], $before['audio_days'], ['text_bn' => 'আজ রাতে কাজ চলবে', 'text_en' => 'Work tonight']],
            [$sent['ai_budget_day_usd'], $sent['ai_steps']['translate']['model'], $sent['ai_prices'], $sent['audio_days'], $sent['announcement']]);
        $this->assertSame([['pro', 'business'], false], [$sent['ai_plans'], $sent['ai_text']]);
        $page->fillForm(['audio_days' => 2])->mountAction('save')->assertHasFormErrors(['audio_days']);
        $this->open(Settings::class)->callAction('test', ['step' => 'extract', 'reason' => 'New key'])->assertNotified('Writing the log does not work');
        $this->assertSame(['settings/save', 'settings/test'], ToolAudit::orderBy('id')->pluck('action')->all());
    }

    public function test_only_an_administrator_may_send_a_file_as_large_as_an_app(): void
    {
        Storage::fake('tmp-for-tests');
        $send = fn () => $this->withHeader('Accept', 'application/json')->post(app(GenerateSignedUploadUrl::class)->forLocal(), ['files' => [UploadedFile::fake()->create('app.apk', 30 * 1024)]]);
        $send()->assertOk()->assertJsonCount(1, 'paths');
        config(['livewire.temporary_file_upload.rules' => null]);
        foreach (['editor', 'customer'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $send()->assertStatus(422);
        }
    }

    public function test_an_app_is_uploaded_published_required_and_withdrawn(): void
    {
        Storage::fake('local');
        $bytes = random_bytes(2048);
        $add = ['platform' => 'android', 'version' => '1.0.0', 'build' => 10, 'min_build' => 0, 'notes_bn' => 'প্রথম সংস্করণ', 'notes_en' => 'First version', 'reason' => 'First build'];
        $this->open(Releases::class)->callAction('add', $add + ['file' => UploadedFile::fake()->createWithContent('app.php', $bytes)])->assertHasActionErrors(['file']);
        $this->open(Releases::class)->callAction('add', $add)->assertHasActionErrors(['url']);
        $this->open(Releases::class)->callAction('add', $add + ['url' => 'http://example.com/app.apk'])->assertHasActionErrors(['url']);
        $this->open(Releases::class)->callAction('add', $add + ['file' => UploadedFile::fake()->createWithContent('app.apk', $bytes)])->assertHasNoActionErrors();
        $release = AppRelease::sole();
        $this->assertSame([hash('sha256', $bytes), 2048, 'draft', 'geckox-sitelog'], [$release->sha256, $release->size, $release->status, $release->product_code]);
        $address = route('app.download', ['geckox-sitelog', 'android']);
        $this->get($address)->assertNotFound();

        $this->open(Releases::class)->callAction('add', $add + ['url' => 'https://example.com/app.apk'])->assertHasActionErrors(['build']);
        $this->open(Releases::class)->callTableAction('publish', $release, ['reason' => 'Tested on a phone'])->assertNotified('Published');
        $this->assertSame([$this->admin->id, 'published'], [$release->fresh()->published_by, $release->fresh()->status]);
        $this->assertSame($bytes, $this->get($address)->assertOk()->streamedContent());
        $this->open(Releases::class)->callTableAction('require', $release, ['reason' => 'Old one loses data']);
        $this->assertSame(10, $release->fresh()->min_build);
        $this->open(Releases::class)->callTableAction('withdraw', $release, ['reason' => 'It crashes']);
        $this->get($address)->assertNotFound();
        Storage::disk('local')->put($release->file, 'changed');
        $this->open(Releases::class)->callTableAction('publish', $release, ['reason' => 'Try again'])->assertNotified('Not published');
        $this->assertSame(['release.added', 'release.published', 'release.required', 'release.withdrawn'], ToolAudit::orderBy('id')->pluck('action')->all());
    }
}
