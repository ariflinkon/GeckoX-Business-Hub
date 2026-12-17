<?php

namespace Tests\Feature;

use App\Filament\Pages\OutreachReports;
use App\Filament\Pages\Settings\ChannelSettings;
use App\Filament\Pages\Settings\LicenseSettings;
use App\Filament\Resources\CheckoutCarts\CheckoutCartResource;
use App\Filament\Resources\Coupons\CouponResource;
use App\Filament\Resources\Licenses\LicenseResource;
use App\Filament\Resources\SmsDevices\SmsDeviceResource;
use App\Filament\Resources\SmsDevices\Widgets\SendersTable;
use App\Filament\Resources\Templates\TemplateResource;
use App\Filament\Resources\Trials\TrialResource;
use App\Models\License;
use App\Models\SmsDevice;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_sidebar_uses_the_new_groups(): void
    {
        $groups = collect(Filament::getPanel('admin')->getNavigationGroups())
            ->map(fn ($g) => is_string($g) ? $g : $g->getLabel())->values()->all();

        $this->assertSame(['Sales & Orders', 'Catalog', 'Outreach', 'Website & Content', 'People', 'System Settings'], $groups);
        $this->assertSame('System Settings', LicenseSettings::getNavigationGroup());
        $this->assertNull(LicenseSettings::getNavigationParentItem());
        $this->assertFalse(SmsDeviceResource::shouldRegisterNavigation());

        // Outreach: reports first, cart recovery and coupons moved in, one Templates and one Channel Settings item.
        foreach ([OutreachReports::class, CheckoutCartResource::class, CouponResource::class, TemplateResource::class, ChannelSettings::class] as $item) {
            $this->assertSame('Outreach', $item::getNavigationGroup(), $item);
        }
        $this->assertSame('Channel Settings', ChannelSettings::getNavigationLabel());
        $this->assertSame('Reports', OutreachReports::getNavigationLabel());
        $this->assertSame('Product orders', TrialResource::getNavigationParentItem());
        $this->assertSame(LicenseResource::getNavigationParentItem(), TrialResource::getNavigationParentItem());

        $html = $this->get('/panel')->assertOk()->getContent();
        foreach (['Reports', 'Channel Settings', 'Templates', 'Cart recovery', 'Coupons'] as $label) {
            $this->assertStringContainsString($label, $html);
        }
        $this->get(LicenseResource::getUrl())->assertOk()->assertSee('Trials'); // next to Licenses under Product orders
        $this->assertStringNotContainsString('E-mail templates', $html);
        $this->assertStringNotContainsString('Mobile app', $html);
    }

    public function test_trials_and_licenses_are_separate_lists(): void
    {
        $user = User::factory()->create();
        License::create(['user_id' => $user->id, 'license_id' => 'LIC-TRIAL0001', 'product_code' => 'pos', 'type' => 'trial', 'status' => 'active', 'expires_at' => now()->addDays(5)]);
        License::create(['user_id' => $user->id, 'license_id' => 'LIC-PAID00001', 'product_code' => 'pos', 'type' => 'lifetime', 'status' => 'active']);
        $this->get(TrialResource::getUrl())->assertOk()->assertSee('LIC-TRIAL0001')->assertDontSee('LIC-PAID00001');
        $this->get(LicenseResource::getUrl())->assertOk()->assertSee('LIC-PAID00001')->assertDontSee('LIC-TRIAL0001');
    }

    public function test_outreach_settings_lists_senders_per_channel(): void
    {
        $this->get('/panel/outreach-settings')->assertOk()->assertSee('WhatsApp');

        $wa = SmsDevice::create(['name' => 'Office WA', 'channel' => 'whatsapp']);
        $sms = SmsDevice::create(['name' => 'Office SIM', 'channel' => 'sms']);

        Livewire::test(SendersTable::class, ['channel' => 'whatsapp'])
            ->assertCanSeeTableRecords([$wa])->assertCanNotSeeTableRecords([$sms]);
        Livewire::test(SendersTable::class, ['channel' => 'sms'])
            ->assertCanSeeTableRecords([$sms])->assertCanNotSeeTableRecords([$wa]);
    }
}
