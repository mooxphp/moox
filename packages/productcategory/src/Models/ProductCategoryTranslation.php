<?php

declare(strict_types=1);

namespace Moox\ProductCategory\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;
use Moox\Support\Active\Models\HasActive;
use Moox\Support\Audit\Models\HasAudit;
use Moox\Support\Publish\Models\HasPublish;
use Moox\Support\SoftDelete\Models\HasSoftDelete;

/**
 * @property int $product_category_id
 * @property string $locale
 * @property string $title
 * @property string $slug
 * @property string|null $description
 */
class ProductCategoryTranslation extends Model
{
    use HasActive;
    use HasAudit;
    use HasPublish;
    use HasSoftDelete;

    protected $table = 'product_category_translations';

    /**
     * @var list<string>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    protected $fillable = [
        'locale',
        'title',
        'slug',
        'description',
    ];

    protected static function booted(): void
    {
        static::saving(function (ProductCategoryTranslation $translation): void {
            if (! $translation->siblingSlugTaken()) {
                return;
            }

            $reference = $translation->productCategory()->value('external_reference');
            $suffix = is_string($reference) ? trim($reference) : '';
            if ($suffix !== '' && ! str_ends_with((string) $translation->slug, '-'.$suffix)) {
                $translation->slug = $translation->slug.'-'.$suffix;
            }

            if ($translation->siblingSlugTaken()) {
                throw ValidationException::withMessages([
                    'slug' => __('productcategory::fields.slug_sibling_taken'),
                ]);
            }
        });
    }

    /**
     * @return BelongsTo<ProductCategory, $this>
     */
    public function productCategory(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class);
    }

    public function siblingSlugTaken(): bool
    {
        if ($this->slug === '') {
            return false;
        }

        $parentId = ProductCategory::query()->whereKey($this->product_category_id)->value('parent_id');

        return static::query()
            ->where('locale', $this->locale)
            ->where('slug', $this->slug)
            ->when($this->exists, fn (Builder $query): Builder => $query->whereKeyNot($this->getKey()))
            ->whereHas('productCategory', function (Builder $query) use ($parentId): void {
                if ($parentId === null) {
                    $query->whereNull('parent_id');

                    return;
                }

                $query->where('parent_id', $parentId);
            })
            ->exists();
    }
}
