<?php

namespace App\Filament\Resources\Software;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Services\OnlineTools;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The project page of every software product: cloud, Excel, desktop and mobile. It has no item in the left bar; a click in
 * Catalog → Products opens it, and everything about the product is in the menu on that page, the same for each. A new
 * product has it by itself; config/tools.php says what a connected online tool can do from here.
 */
class SoftwareResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $slug = 'software';

    protected static ?string $modelLabel = 'Product';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $recordTitleAttribute = 'slug';

    /** The same product is already found through Products. */
    protected static bool $isGloballySearchable = false;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('type', ProductResource::TYPE);
    }

    public static function getRecordTitle(?Model $record): string
    {
        return $record instanceof Product ? (string) $record->tr('name', 'en') : static::getModelLabel();
    }

    /** @return class-string<Page>[] the menu inside a project. A page that a project has no use for hides itself. */
    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([
            Pages\Overview::class, Pages\Customers::class, Pages\EditProject::class,
            Pages\TenderData::class, Pages\TenderRules::class, Pages\TenderReports::class, Pages\PhoneReports::class, Pages\ReadyList::class, Pages\CosmeticsList::class, Pages\GoldRates::class, Pages\GoldRules::class, Pages\CountryRules::class, Pages\PriceTable::class, Pages\SourcedLists::class, Pages\Branding::class, Pages\ChannelControl::class, Pages\ChannelReport::class, Pages\AiLog::class, Pages\Releases::class, Pages\Settings::class, Pages\History::class,
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return ProductResource::form($schema);
    }

    /** Whether the project is an online tool that this website can talk to. */
    public static function connection(Product $product): string
    {
        return match (true) {
            ! OnlineTools::is($product->license_product_code) => 'Not an online tool',
            app(OnlineTools::class)->ready($product->license_product_code) => 'Connected',
            default => 'Secret missing',
        };
    }

    public static function getPages(): array
    {
        return [
            'view' => Pages\Overview::route('/{record}'),
            'customers' => Pages\Customers::route('/{record}/customers'),
            'edit' => Pages\EditProject::route('/{record}/product'),
            'data' => Pages\TenderData::route('/{record}/data'),
            'rules' => Pages\TenderRules::route('/{record}/rules'),
            'reports' => Pages\TenderReports::route('/{record}/reports'),
            'phone-reports' => Pages\PhoneReports::route('/{record}/phone-reports'),
            'ready-list' => Pages\ReadyList::route('/{record}/ready-list'),
            'cosmetics-list' => Pages\CosmeticsList::route('/{record}/cosmetics-list'),
            'gold-rates' => Pages\GoldRates::route('/{record}/gold-rates'),
            'gold-rules' => Pages\GoldRules::route('/{record}/gold-rules'),
            'country-rules' => Pages\CountryRules::route('/{record}/country-rules'),
            'price-table' => Pages\PriceTable::route('/{record}/price-table'),
            'lists' => Pages\SourcedLists::route('/{record}/lists'),
            'branding' => Pages\Branding::route('/{record}/branding'),
            'channels' => Pages\ChannelControl::route('/{record}/channels'),
            'channel-report' => Pages\ChannelReport::route('/{record}/channel-report'),
            'ai-log' => Pages\AiLog::route('/{record}/ai-log'),
            'releases' => Pages\Releases::route('/{record}/releases'),
            'settings' => Pages\Settings::route('/{record}/settings'),
            'history' => Pages\History::route('/{record}/history'),
        ];
    }
}
