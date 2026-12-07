<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\belongsTo;
use Illuminate\Database\Eloquent\Relations\hasOne;
use App\Models\Unit;
use App\Models\MasterItems;

class StockItem extends Model
{
    use HasFactory;

    public $table = 'stock_items';

    public function Unit(): hasOne {
        return  $this->hasOne(Unit::class,'id','unit');
    }

    public function unitDetail(): hasOne {
        return  $this->hasOne(Unit::class,'id','unit');
    }

    public function MasterItems(){
        return $this->hasMany(MasterItems::class, 'item_id', 'id');
    }

    public function categoryDetail(): belongsTo
    {
        return $this->belongsTo(Category::class, 'category', 'id');
    }

    public function subCategoryDetail(): belongsTo
    {
        return $this->belongsTo(ItemSubCategory::class, 'sub_category', 'id');
    }

    public function variants()
    {
        return $this->hasMany(StockItemVariant::class, 'item_id', 'id');
    }

    public function activeVariants()
    {
        return $this->hasMany(StockItemVariant::class, 'item_id', 'id')->where('status', 1);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    public static function syncAggregateStock(int $itemId): void
    {
        $totalStock = (float) StockItemVariant::where('item_id', $itemId)->sum('stock_quantity');
        self::where('id', $itemId)->update(['quantity' => $totalStock]);
    }

    /**
     * Load items and their variants payload for Purchase, Sales, and Challan forms.
     */
    public static function buildItemVariantsPayload(array $includeItemIds = [], array $includeVariantIds = []): array
    {
        $includeItemIds = array_values(array_unique(array_filter(array_map('intval', $includeItemIds))));
        $includeVariantIds = array_values(array_unique(array_filter(array_map('intval', $includeVariantIds))));

        $items = self::with([
            'unitDetail',
            'variants' => function ($q) use ($includeVariantIds) {
                $q->with(['category', 'layer2', 'layer3', 'layer4', 'layer5'])
                    ->where(function ($sub) use ($includeVariantIds) {
                        $sub->where('status', 1);
                        if (!empty($includeVariantIds)) {
                            $sub->orWhereIn('id', $includeVariantIds);
                        }
                    })
                    ->orderBy('id', 'ASC');
            },
        ])
            ->where(function ($q) use ($includeItemIds) {
                $q->where('status', 1);
                if (!empty($includeItemIds)) {
                    $q->orWhereIn('id', $includeItemIds);
                }
            })
            ->orderBy('name', 'ASC')
            ->get();

        $variantsMap = [];
        $variantIndex = [];

        foreach ($items as $item) {
            $unitName = $item->unitDetail->name ?? '';
            $list = [];
            foreach ($item->variants as $v) {
                $entry = [
                    'id' => (int) $v->id,
                    'item_id' => (int) $item->id,
                    'label' => $v->display_name,
                    'category_path' => $v->category_path,
                    'variant_name' => $v->variant_name,
                    'barcode' => $v->barcode,
                    'part_no' => $v->part_no,
                    'purchase_rate' => (float) $v->purchase_rate,
                    'sales_rate' => (float) $v->sales_rate,
                    'stock_quantity' => (float) $v->stock_quantity,
                    'unit_name' => $unitName,
                    'status' => (int) $v->status,
                ];
                $list[] = $entry;
                $variantIndex[$v->id] = $entry;
            }
            $variantsMap[$item->id] = $list;
        }

        return [
            'items' => $items,
            'variantsMap' => $variantsMap,
            'variantIndex' => $variantIndex,
        ];
    }

    protected $fillable = [
        'name',
        'name_bn',
        'alias',
        'category',
        'sub_category',
        'unit',
        'status',
        'salesRate',
        'purchaseRate',
        'manufacturer',
        'barcode',
        'part_no',
        'quantity'
    ];

    protected $hidden = ['created_at', 'updated_at'];

    public function SalesItems(): belongsTo {
        return  $this->belongsTo(SalesItems::class,'id','item_id');
    }
}
