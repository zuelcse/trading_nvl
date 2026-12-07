<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ItemSubCategory;
use App\Models\Manufacturer;
use App\Models\StockItem;
use App\Models\StockItemVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ItemVariantController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index($itemId)
    {
        $item = StockItem::with('unitDetail')->findOrFail($itemId);
        $variants = StockItemVariant::with([
            'category',
            'layer2',
            'layer3',
            'layer4',
            'layer5',
            'manufacturer',
        ])
            ->where('item_id', $itemId)
            ->orderBy('id', 'ASC')
            ->get();

        $categories = Category::orderBy('name', 'ASC')->pluck('name', 'id');
        $manufacturers = Manufacturer::orderBy('name', 'ASC')->pluck('name', 'id');

        return view('application.stockItem.variants', compact(
            'item',
            'variants',
            'categories',
            'manufacturers'
        ));
    }

    public function store(Request $request, $itemId)
    {
        $item = StockItem::findOrFail($itemId);
        $validated = $this->validateVariant($request);

        $layerData = $this->resolveCategoryLayers($validated);

        StockItemVariant::create([
            'item_id' => $item->id,
            'category_id' => $layerData['category_id'],
            'layer_2_id' => $layerData['layer_2_id'],
            'layer_3_id' => $layerData['layer_3_id'],
            'layer_4_id' => $layerData['layer_4_id'],
            'layer_5_id' => $layerData['layer_5_id'],
            'category_node_id' => $layerData['category_node_id'],
            'layer_depth' => $layerData['layer_depth'],
            'variant_name' => $this->nullIfEmpty($validated['variant_name'] ?? null),
            'manufacturer_id' => !empty($validated['manufacturer_id']) ? (int) $validated['manufacturer_id'] : null,
            'barcode' => $this->nullIfEmpty($validated['barcode'] ?? null),
            'part_no' => $this->nullIfEmpty($validated['part_no'] ?? null),
            'purchase_rate' => (float) ($validated['purchase_rate'] ?? 0),
            'sales_rate' => (float) ($validated['sales_rate'] ?? 0),
            'opening_stock' => (float) ($validated['opening_stock'] ?? 0),
            'stock_quantity' => (float) ($validated['stock_quantity'] ?? ($validated['opening_stock'] ?? 0)),
            'status' => (int) ($validated['status'] ?? 1),
        ]);

        StockItem::syncAggregateStock((int) $item->id);

        return redirect()
            ->route('stockitem-variants', $item->id)
            ->with('success', 'Item variant added successfully!');
    }

    public function update(Request $request, $variantId)
    {
        $variant = StockItemVariant::findOrFail($variantId);
        $validated = $this->validateVariant($request, $variant->id);

        $layerData = $this->resolveCategoryLayers($validated);

        $variant->update([
            'category_id' => $layerData['category_id'],
            'layer_2_id' => $layerData['layer_2_id'],
            'layer_3_id' => $layerData['layer_3_id'],
            'layer_4_id' => $layerData['layer_4_id'],
            'layer_5_id' => $layerData['layer_5_id'],
            'category_node_id' => $layerData['category_node_id'],
            'layer_depth' => $layerData['layer_depth'],
            'variant_name' => $this->nullIfEmpty($validated['variant_name'] ?? null),
            'manufacturer_id' => !empty($validated['manufacturer_id']) ? (int) $validated['manufacturer_id'] : null,
            'barcode' => $this->nullIfEmpty($validated['barcode'] ?? null),
            'part_no' => $this->nullIfEmpty($validated['part_no'] ?? null),
            'purchase_rate' => (float) ($validated['purchase_rate'] ?? 0),
            'sales_rate' => (float) ($validated['sales_rate'] ?? 0),
            'opening_stock' => (float) ($validated['opening_stock'] ?? $variant->opening_stock),
            'stock_quantity' => (float) ($validated['stock_quantity'] ?? $variant->stock_quantity),
            'status' => (int) ($validated['status'] ?? 1),
        ]);

        StockItem::syncAggregateStock((int) $variant->item_id);

        return redirect()
            ->route('stockitem-variants', $variant->item_id)
            ->with('success', 'Item variant updated successfully!');
    }

    public function destroy($variantId)
    {
        $variant = StockItemVariant::findOrFail($variantId);

        $usedInMaster = DB::table('master_items')->where('variant_id', $variant->id)->exists();
        $usedInChallan = DB::table('challan_items')->where('variant_id', $variant->id)->exists();

        if ($usedInMaster || $usedInChallan) {
            return redirect()
                ->back()
                ->with('error', 'Cannot delete this variant because it is already used in Purchase, Sales, or Challan transactions.');
        }

        $itemId = (int) $variant->item_id;
        $variant->delete();
        StockItem::syncAggregateStock($itemId);

        return redirect()
            ->route('stockitem-variants', $itemId)
            ->with('success', 'Item variant deleted successfully!');
    }

    public function variantsByItem($itemId)
    {
        $item = StockItem::with('unitDetail')->find($itemId);
        if (!$item) {
            return response()->json([]);
        }

        $variants = StockItemVariant::with(['category', 'layer2', 'layer3', 'layer4', 'layer5'])
            ->where('item_id', $itemId)
            ->where('status', 1)
            ->orderBy('id', 'ASC')
            ->get()
            ->map(function ($v) use ($item) {
                return [
                    'id' => (int) $v->id,
                    'item_id' => (int) $v->item_id,
                    'label' => $v->display_name,
                    'category_path' => $v->category_path,
                    'variant_name' => $v->variant_name,
                    'barcode' => $v->barcode,
                    'part_no' => $v->part_no,
                    'purchase_rate' => (float) $v->purchase_rate,
                    'sales_rate' => (float) $v->sales_rate,
                    'stock_quantity' => (float) $v->stock_quantity,
                    'unit_name' => $item->unitDetail->name ?? '',
                ];
            })->values();

        return response()->json($variants);
    }

    public function variantDetails($variantId)
    {
        $variant = StockItemVariant::with(['item.unitDetail', 'category', 'layer2', 'layer3', 'layer4', 'layer5'])->find($variantId);
        if (!$variant) {
            return response()->json(['status' => false], 404);
        }

        return response()->json([
            'status' => true,
            'data' => [
                'id' => (int) $variant->id,
                'item_id' => (int) $variant->item_id,
                'item_name' => $variant->item->name ?? '',
                'label' => $variant->display_name,
                'category_path' => $variant->category_path,
                'variant_name' => $variant->variant_name,
                'barcode' => $variant->barcode,
                'part_no' => $variant->part_no,
                'purchase_rate' => (float) $variant->purchase_rate,
                'sales_rate' => (float) $variant->sales_rate,
                'stock_quantity' => (float) $variant->stock_quantity,
                'unit_name' => $variant->item->unitDetail->name ?? '',
            ],
        ]);
    }

    protected function validateVariant(Request $request, ?int $ignoreVariantId = null): array
    {
        $rules = [
            'category_id' => 'required|integer|exists:category,id',
            'layer_2_id' => [
                'required',
                'integer',
                Rule::exists('item_sub_categories', 'id')->where(function ($q) use ($request) {
                    $q->where('category_id', (int) $request->input('category_id'))
                        ->whereNull('parent_id');
                }),
            ],
            'layer_3_id' => [
                'nullable',
                'integer',
                Rule::exists('item_sub_categories', 'id')->where(function ($q) use ($request) {
                    $q->where('parent_id', (int) $request->input('layer_2_id'));
                }),
            ],
            'layer_4_id' => [
                'nullable',
                'integer',
                Rule::exists('item_sub_categories', 'id')->where(function ($q) use ($request) {
                    $q->where('parent_id', (int) $request->input('layer_3_id'));
                }),
            ],
            'layer_5_id' => [
                'nullable',
                'integer',
                Rule::exists('item_sub_categories', 'id')->where(function ($q) use ($request) {
                    $q->where('parent_id', (int) $request->input('layer_4_id'));
                }),
            ],
            'variant_name' => 'nullable|string|max:255',
            'manufacturer_id' => 'nullable|integer|exists:manufacturer,id',
            'barcode' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('stock_item_variants', 'barcode')->ignore($ignoreVariantId),
            ],
            'part_no' => 'nullable|string|max:255',
            'purchase_rate' => 'nullable|numeric|min:0',
            'sales_rate' => 'nullable|numeric|min:0',
            'opening_stock' => 'nullable|numeric|min:0',
            'stock_quantity' => 'nullable|numeric',
            'status' => 'required|in:0,1',
        ];

        $messages = [
            'category_id.required' => 'Category (Layer 1) is required.',
            'layer_2_id.required' => 'Layer 2 (Sub Category) is required so the variant has at least 2 layers.',
            'layer_2_id.exists' => 'Selected Layer 2 does not belong to the selected Category.',
            'layer_3_id.exists' => 'Selected Layer 3 does not belong to Layer 2.',
            'layer_4_id.exists' => 'Selected Layer 4 does not belong to Layer 3.',
            'layer_5_id.exists' => 'Selected Layer 5 does not belong to Layer 4.',
            'barcode.unique' => 'This barcode is already assigned to another variant.',
        ];

        return $request->validate($rules, $messages);
    }

    protected function resolveCategoryLayers(array $validated): array
    {
        $categoryId = (int) $validated['category_id'];
        $l2 = !empty($validated['layer_2_id']) ? (int) $validated['layer_2_id'] : null;
        $l3 = ($l2 && !empty($validated['layer_3_id'])) ? (int) $validated['layer_3_id'] : null;
        $l4 = ($l3 && !empty($validated['layer_4_id'])) ? (int) $validated['layer_4_id'] : null;
        $l5 = ($l4 && !empty($validated['layer_5_id'])) ? (int) $validated['layer_5_id'] : null;

        $deepestNodeId = $l5 ?? $l4 ?? $l3 ?? $l2;
        $depth = $l5 ? 5 : ($l4 ? 4 : ($l3 ? 3 : ($l2 ? 2 : 1)));

        return [
            'category_id' => $categoryId,
            'layer_2_id' => $l2,
            'layer_3_id' => $l3,
            'layer_4_id' => $l4,
            'layer_5_id' => $l5,
            'category_node_id' => $deepestNodeId,
            'layer_depth' => $depth,
        ];
    }

    protected function nullIfEmpty($val): ?string
    {
        $trimmed = trim((string) $val);
        return $trimmed !== '' ? $trimmed : null;
    }
}
