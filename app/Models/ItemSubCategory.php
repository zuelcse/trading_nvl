<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ItemSubCategory extends Model
{
    use HasFactory;

    protected $table = 'item_sub_categories';

    protected $fillable = [
        'category_id',
        'parent_id',
        'level',
        'name',
        'is_active',
    ];

    protected $casts = [
        'category_id' => 'integer',
        'parent_id' => 'integer',
        'level' => 'integer',
        'is_active' => 'integer',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    public function parent()
    {
        return $this->belongsTo(ItemSubCategory::class, 'parent_id', 'id');
    }

    public function children()
    {
        return $this->hasMany(ItemSubCategory::class, 'parent_id', 'id')->orderBy('name', 'ASC');
    }

    public function variants()
    {
        return $this->hasMany(StockItemVariant::class, 'category_node_id', 'id');
    }

    public function layerVariants()
    {
        return StockItemVariant::where(function ($q) {
            $q->where('layer_2_id', $this->id)
                ->orWhere('layer_3_id', $this->id)
                ->orWhere('layer_4_id', $this->id)
                ->orWhere('layer_5_id', $this->id)
                ->orWhere('category_node_id', $this->id);
        });
    }

    public function stockItems()
    {
        return $this->hasMany(StockItem::class, 'sub_category', 'id');
    }

    public function getHierarchyPathAttribute(): string
    {
        $names = [];
        $current = $this;
        $guard = 0;

        while ($current && $guard < 6) {
            array_unshift($names, $current->name);
            $current = $current->parent;
            $guard++;
        }

        if ($this->category) {
            array_unshift($names, $this->category->name);
        }

        return implode(' > ', $names);
    }

    public function getAll()
    {
        return ItemSubCategory::orderBy('name', 'ASC')->pluck('name', 'id');
    }
}
