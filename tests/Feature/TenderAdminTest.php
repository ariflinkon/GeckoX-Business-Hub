<?php

namespace Tests\Feature;

use App\Filament\Resources\CloudProjects\CloudProjectResource;
use App\Filament\Resources\CloudProjects\Pages\Customers;
use App\Filament\Resources\CloudProjects\Pages\Overview;
use App\Filament\Resources\CloudProjects\Pages\Settings;
use App\Filament\Resources\CloudProjects\Pages\TenderData;
use App\Filament\Resources\CloudProjects\Pages\TenderReports;
use App\Filament\Resources\CloudProjects\Pages\TenderRules;
use App\Models\Product;
use App\Models\ToolAudit;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/** Tender Match Engine inside Cloud projects. The answers are real ones of the tool, kept in tests/Fixtures/tender-admin.json. */
class TenderAdminTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, array<string, mixed>> */
    private array $answers;

    /** @var list<array{0: string, 1: array<string, mixed>}> what the tool was asked to change */
    private array $changes = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['tools.geckox-tender.secret' => 'tender-secret']);
        $this->answers = json_decode((string) file_get_contents(base_path('tests/Fixtures/tender-admin.json')), true);
        Http::fake(function (Request $request) {
            $path = explode('/site/admin/', $request->url())[1];
            $data = json_decode($request->body(), true) ?: [];
            if (isset($data['reason'])) {
                $this->changes[] = [$path, $data];

                return Http::response($this->answers[$path] ?? ['ok' => true, 'message' => 'Done', 'data' => null], ($this->answers[$path]['ok'] ?? true) ? 200 : 422);
            }

            return Http::response($this->answers[$path] ?? ['message' => 'Not found'], isset($this->answers[$path]) ? 200 : 404);
        });
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    /** @param class-string $page */
    private function open(string $page): Testable
    {
        return Livewire::test($page, ['record' => Product::where('license_product_code', 'geckox-tender')->value('id')]);
    }

    /** @param array<string, mixed> $sent */
    private function assertChanged(string $path, array $sent): void
    {
        $this->assertNotEmpty($this->changes, "Nothing was sent for $path");
        [$last, $data] = end($this->changes);
        $this->assertSame($path, $last);
        $this->assertSame($sent, array_intersect_key($data, $sent));
        $this->assertNotEmpty($data['reason']);
        $this->assertSame(auth()->user()->getAuthIdentifier(), (int) $data['admin']);
        $this->assertNotEmpty($data['request']);
        $audit = ToolAudit::latest('id')->firstOrFail();
        $this->assertSame($path, $audit->action);
    }

    public function test_every_page_shows_the_tools_own_answer(): void
    {
        $this->open(Overview::class)->assertSee('Tender collection')->assertSee('Running')->assertSee('Reported matches');
        $this->open(Customers::class)->assertSee('মেসার্স নির্মাণ ট্রেডার্স')->assertSee('Trial');
        $this->open(TenderData::class)->assertSee('No closing date found')->assertSee('1111111')->assertActionVisible('pause')->assertActionHidden('resume');
        $this->open(TenderRules::class)->assertSee('Work type')->assertSee('First version')->assertSee('e-PW3');
        $this->open(TenderReports::class)->assertSee('The estimate looks too low')->assertSee('Check the document');
        $this->open(Settings::class)->assertSee('Work tonight')->assertSee('Open the protected area');
    }

    public function test_details_open_and_hold_no_customer_figures(): void
    {
        $this->open(Customers::class)->mountTableAction('details', '1')->assertMountedActionModalSee(['rakib@example.com', 'No consent']);
        $this->open(TenderReports::class)->mountTableAction('details', '1')->assertMountedActionModalSee(['Requirement', 'own figures are not shown here.']);
    }

    public function test_the_collection_is_paused_and_resumed_with_a_reason(): void
    {
        $this->open(TenderData::class)->callAction('pause', ['reason' => ''])->assertHasActionErrors(['reason']);
        $this->assertSame([], $this->changes);
        $this->open(TenderData::class)->callAction('pause', ['reason' => 'Portal maintenance']);
        $this->assertChanged('collector/switch', ['action' => 'pause']);
        $this->open(TenderData::class)->callAction('run', ['kind' => 'recheck', 'reason' => 'Checking by hand']);
        $this->assertChanged('collector/run', ['kind' => 'recheck']);
        $this->answers['collector']['data']['health']['circuit'] = 'open';
        $this->open(TenderData::class)->assertSee('the portal refused us')->assertActionHidden('run')->callAction('resume', ['reason' => 'The block was lifted']);
        $this->assertChanged('collector/switch', ['action' => 'resume']);
    }

    public function test_unread_pages_and_files(): void
    {
        $this->open(TenderData::class)->callAction('retry', ['reason' => 'New parser'], ['id' => 1, 'ref' => '900001']);
        $this->assertChanged('quality/retry', ['failure' => 1]);
        $this->open(TenderData::class)->callAction('dismiss', ['reason' => 'Cancelled tender'], ['id' => 1, 'ref' => '900001']);
        $this->assertChanged('quality/dismiss', ['failure' => 1]);
        $this->open(TenderData::class)->callAction('import', ['file' => UploadedFile::fake()->createWithContent('tenders.csv', "id,title\n1,Road"), 'reason' => 'Added by hand'])->assertHasNoActionErrors();
        $this->assertChanged('quality/import', ['file_name' => 'tenders.csv', 'file_content' => base64_encode("id,title\n1,Road")]);
    }

    public function test_rules_are_changed(): void
    {
        $weights = ['work_type' => 30, 'past_work' => 30, 'district' => 15, 'value' => 15, 'method_time' => 10];
        $this->open(TenderRules::class)->callAction('weights', ['weights' => $weights, 'reason' => 'Past work matters more'])->assertHasNoActionErrors();
        $this->assertChanged('rules/weights', ['weights' => $weights, 'note' => 'Past work matters more']);
        $this->open(TenderRules::class)->callAction('addPhrase', ['work_type_code' => 'roads', 'phrase' => 'HBB road', 'negative' => false, 'reason' => 'Seen often'])->assertHasNoActionErrors();
        $this->assertChanged('phrases/add', ['work_type_code' => 'roads', 'phrase' => 'HBB road', 'negative' => false]);
        $this->open(TenderRules::class)->callAction('removePhrase', ['reason' => 'Too wide'], ['id' => 3, 'phrase' => 'road']);
        $this->assertChanged('phrases/delete', ['phrase' => 3]);
        $this->open(TenderRules::class)->callAction('restore', ['reason' => 'Back to the first'], ['id' => 1]);
        $this->assertChanged('rules/restore', ['version' => 1]);
        $district = $this->answers['rules']['data']['districts'][0]['code'];
        $this->open(TenderRules::class)->callAction('addAlias', ['alias' => 'Daka', 'district_code' => $district, 'reason' => 'Spelling error in notices'])->assertHasNoActionErrors();
        $this->assertChanged('aliases/add', ['alias' => 'Daka', 'district_code' => $district]);
        $this->open(TenderRules::class)->callAction('tryTitle', ['title' => 'Improvement of BC road'])->assertNotified();
    }

    public function test_templates_are_edited_tested_and_switched(): void
    {
        $template = $this->answers['rules']['data']['templates'][0];
        $which = ['id' => $template['id'], 'code' => $template['code']];
        $current = collect($template['versions'])->firstWhere('version', $template['active_version'])['definition'];
        $this->open(TenderRules::class)->callAction('editTemplate', ['reason' => 'Checked, no change'], $which)->assertHasNoActionErrors();
        $this->assertChanged('templates/save', ['template' => $template['id']]);
        $this->assertSame($current, json_decode(end($this->changes)[1]['definition'], true), 'The form opens with the version in use.');
        $this->open(TenderRules::class)->callAction('editTemplate', ['definition' => '{broken', 'reason' => 'A mistake'], $which)->assertHasActionErrors(['definition']);
        $this->open(TenderRules::class)->callAction('useTemplate', ['version' => $template['active_version'], 'reason' => 'Go back'], $which)->assertHasNoActionErrors();
        $this->assertChanged('templates/activate', ['template' => $template['id'], 'version' => $template['active_version']]);
        $this->open(TenderRules::class)->callAction('testTemplate', ['text' => 'ITT 13.1(a) five years'], $which)->assertNotified();
    }

    public function test_companies_reports_and_notices(): void
    {
        $this->open(Customers::class)->callTableAction('suspend', '1', ['reason' => 'Asked by the owner']);
        $this->assertChanged('customer/suspend', ['company' => 1]);
        $this->open(Customers::class)->callTableAction('recheck', '1', ['reason' => 'Paid just now']);
        $this->assertChanged('customer/refresh', ['company' => 1]);
        $this->open(TenderReports::class)->callTableAction('close', '1', ['reason' => 'The estimate was right']);
        $this->assertChanged('matches/close', ['match' => 1]);
        $this->open(Settings::class)->callAction('announce', ['title' => 'Work tonight', 'body' => 'From 11 pm', 'reason' => 'Server work'])->assertHasNoActionErrors();
        $this->assertChanged('content/announce', ['title' => 'Work tonight', 'body' => 'From 11 pm']);
        $this->open(Settings::class)->callAction('endNotice', ['reason' => 'Work is done'], ['id' => 1, 'title' => 'Work tonight']);
        $this->assertChanged('content/end', ['announcement' => 1]);
    }

    public function test_a_refusal_and_a_silent_tool_are_said_plainly(): void
    {
        $this->answers['rules/weights'] = ['ok' => false, 'message' => 'The weights must add up to 100.'];
        $this->open(TenderRules::class)->callAction('weights', ['reason' => 'Trying it out'])->assertNotified();
        $this->answers = [];
        foreach ([Overview::class, Customers::class, TenderData::class, TenderRules::class, TenderReports::class, Settings::class] as $page) {
            $this->open($page)->assertOk();
        }
        $this->open(TenderData::class)->assertSee('Nothing to show')->assertActionHidden('pause')->assertActionHidden('resume');
    }

    public function test_only_administrators_get_in(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'editor']));
        $id = Product::where('license_product_code', 'geckox-tender')->value('id');
        foreach (['data', 'rules', 'reports'] as $page) {
            $this->get(CloudProjectResource::getUrl($page, ['record' => $id]))->assertForbidden();
        }
    }
}
