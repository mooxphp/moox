<?php

declare(strict_types=1);

namespace Moox\ProductCategory\Resources\ProductCategory\Pages;

use Moox\ProductCategory\Resources\ProductCategoryResource;
use Moox\Tree\Filament\Concerns\RendersAsTreeIndexInspector;

class TreeInspectorProductCategory extends EditProductCategory
{
    use RendersAsTreeIndexInspector;

    protected static string $resource = ProductCategoryResource::class;
}
