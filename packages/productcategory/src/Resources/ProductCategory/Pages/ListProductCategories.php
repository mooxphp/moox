<?php

declare(strict_types=1);

namespace Moox\ProductCategory\Resources\ProductCategory\Pages;

use Moox\ProductCategory\Resources\ProductCategoryResource;
use Moox\Tree\Filament\Pages\TreeIndexListRecords;

class ListProductCategories extends TreeIndexListRecords
{
    protected static string $resource = ProductCategoryResource::class;
}
