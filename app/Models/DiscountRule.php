<?php

namespace App\Models;

use Database\Factories\DiscountRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A deal, such as "10% off Home & Kitchen". The rule class whose type()
 * matches `type` decides which cart lines it applies to and how much it
 * takes off; `settings` are that rule's parameters. A new deal is a new
 * row; a new kind of deal is a new rule class.
 *
 * @property int $id
 * @property string $type
 * @property string $name Shown to the customer next to the discount.
 * @property array<string, mixed> $settings
 * @property bool $active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['type', 'name', 'settings', 'active'])]
class DiscountRule extends Model
{
    /** @use HasFactory<DiscountRuleFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'active' => 'boolean',
        ];
    }
}
