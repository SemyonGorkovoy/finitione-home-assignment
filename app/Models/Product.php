<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $product_category_id
 * @property string $name
 * @property string|null $description
 * @property string|null $image_url A site path (/storage/products/...) or a full URL.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int $offers_count Only when loaded with withCount('offers').
 */
#[Fillable(['product_category_id', 'name', 'description', 'image_url'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<ProductCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    /**
     * Every vendor's offer for this product, at that vendor's price.
     *
     * @return HasMany<Offer, $this>
     */
    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    /**
     * The image as an absolute URL, or null when the product has none.
     */
    public function imageUrl(): ?string
    {
        return $this->image_url !== null ? url($this->image_url) : null;
    }
}
