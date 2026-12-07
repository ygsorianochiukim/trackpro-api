<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'slug', 'name', 'description', 'fleet_size', 'price', 'billing_period', 'yearly_discount',
    'features', 'recommended_for', 'comparison',
    'is_popular', 'sort_order', 'is_default', 'is_active',
])]
class SubscriptionPlan extends Model
{
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'yearly_discount' => 'integer',
            'features' => 'array',
            'recommended_for' => 'array',
            'comparison' => 'array',
            'is_popular' => 'boolean',
            'sort_order' => 'integer',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function yearlyPrice(): int
    {
        return (int) round($this->price * 12 * (100 - $this->yearly_discount) / 100);
    }

    /** The plan used when provisioning a subscription from a paid order. */
    public static function default(): ?self
    {
        return static::where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('price')
            ->first();
    }
}
