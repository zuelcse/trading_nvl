<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class StockItemVariant extends Model
{
    use HasFactory;

    protected $table = 'stock_item_variants';

    protected $fillable = [
        'item_id',
        'category_id',
        'layer_2_id',
        'layer_3_id',
        'layer_4_id',
        'layer_5_id',
        'category_node_id',
        'layer_depth',
        'variant_name',
        'manufacturer_id',
        'barcode',
        'part_no',
        'purchase_rate',
        'sales_rate',
        'opening_stock',
        'stock_quantity',
        'status',
    ];

    protected $casts = [
        'purchase_rate' => 'float',
        'sales_rate' => 'float',
        'opening_stock' => 'float',
        'stock_quantity' => 'float',
        'layer_depth' => 'integer',
        'status' => 'integer',
    ];

    protected $appends = ['category_path', 'display_name'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(StockItem::class, 'item_id', 'id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    public function layer2(): BelongsTo
    {
        return $this->belongsTo(ItemSubCategory::class, 'layer_2_id', 'id');
    }

    public function layer3(): BelongsTo
    {
        return $this->belongsTo(ItemSubCategory::class, 'layer_3_id', 'id');
    }

    public function layer4(): BelongsTo
    {
        return $this->belongsTo(ItemSubCategory::class, 'layer_4_id', 'id');
    }

    public function layer5(): BelongsTo
    {
        return $this->belongsTo(ItemSubCategory::class, 'layer_5_id', 'id');
    }

    public function categoryNode(): BelongsTo
    {
        return $this->belongsTo(ItemSubCategory::class, 'category_node_id', 'id');
    }

    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(Manufacturer::class, 'manufacturer_id', 'id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    public function getCategoryPathAttribute(): string
    {
        $parts = array_filter([
            $this->category?->name,
            $this->layer2?->name,
            $this->layer3?->name,
            $this->layer4?->name,
            $this->layer5?->name,
        ], fn ($val) => $val !== null && $val !== '');

        return implode(' > ', $parts);
    }

    public function getDisplayNameAttribute(): string
    {
        $path = $this->category_path;
        $label = trim((string) ($this->variant_name ?? ''));

        if ($label !== '' && $path !== '' && strcasecmp($label, $path) !== 0) {
            return $path . ' — ' . $label;
        }

        return $label !== '' ? $label : ($path !== '' ? $path : 'Variant #' . $this->id);
    }

    public function getFullLabelAttribute(): string
    {
        $itemName = $this->item?->name ?? 'Item';
        return $itemName . ' (' . $this->display_name . ')';
    }

    /**
     * Atomically adjust variant stock quantity and keep parent StockItem aggregate synced.
     */
    public static function adjustStock(int $variantId, float $delta): void
    {
        if ($delta == 0.0) {
            return;
        }

        $variant = self::find($variantId);
        if (!$variant) {
            return;
        }

        self::where('id', $variantId)->update([
            'stock_quantity' => DB::raw('stock_quantity + (' . (float) $delta . ')'),
        ]);

        StockItem::syncAggregateStock((int) $variant->item_id);
    }
}
