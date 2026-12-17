<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings\LicenseSettings;
use App\Filament\Pages\Settings\MailSettings;
use App\Filament\Resources\SmsDevices\SmsDeviceResource;
use App\Filament\Resources\SmsDevices\Widgets\SendersTable;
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
        $this->assertSame('Outreach', MailSettings::getNavigationGroup());
        $this->assertFalse(SmsDeviceResource::shouldRegisterNavigation());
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
