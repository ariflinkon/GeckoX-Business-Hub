<?php

namespace App\Filament\Resources\CloudProjects\Pages;

use App\Models\Product;

/** The same head on every page of a project: its name, its code and whether customers see it. */
trait ShowsProject
{
    public function getTitle(): string
    {
        return $this->getRecordTitle().': '.static::getNavigationLabel();
    }

    public function getHeading(): string
    {
        return $this->getRecordTitle();
    }

    public function getSubheading(): string
    {
        /** @var Product $product */
        $product = $this->getRecord();

        return ($product->is_active ? 'Live on the website' : 'Hidden on the website').($product->license_product_code ? ' · '.$product->license_product_code : '');
    }

    public function getBreadcrumb(): string
    {
        return static::getNavigationLabel();
    }
}
