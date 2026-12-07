<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\VoucherType;
use App\Models\VoucherNumbers;
use App\Models\Receipt;
use App\Models\SalesOrder;
use App\Models\DeletedVoucher;
use App\Models\Subgroups;
use App\Models\Areas;
use App\Models\Unit;
use App\Models\Category;
use App\Models\ItemSubCategory;
use App\Models\Manufacturer;
use App\Models\Terriitorys;
use App\Models\Group;
use App\Models\StockItem;
use App\Models\StockItemVariant;
use App\Models\Ledger;
use App\Models\WorkName;
use App\Models\WorkType;
use App\Models\MasterSize;
use App\Models\MasterColor;
use App\Models\MasterWeight;
use App\Models\MasterPaper;
use App\Models\MasterLamination;

use Auth;

class SettingController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }


    public function group(){
        $groups = Group::paginate(60);
        // dd($groups);
        return view('application.setting.groupList', compact('groups'));
    }

    public function subGroup(){
        $subgroups = Subgroups::with('Group')->orderBy('alias','ASC')->paginate(50);
        // dd($subgroups);
        return view('application.setting.subGroupList', compact('subgroups'));
    }

    public function subGroupCreate(){
        $unit = new Group();
        $allGroup = $unit->getAll();
        return view('application.setting.subGroupCreate', compact('allGroup'));
    }

    public function subGroupCreateAction(Request $request){
        $request->validate(
            [
                'main_group_id' => 'required',
                'name' => 'required|string|max:255|unique:group_sub',
            ],
            [
                'main_group_id.required' => 'Group is required',
                'name.required' => 'Name is required',
                'name.unique' => 'This name already exists.',
            ]
        );

        $maxSub = Subgroups::where('main_group_id',$request->main_group_id)->max('alias');
        if($maxSub) {
            $maxSub = sprintf("%05d",($maxSub + 1));
        }else{
            $groupAlias = Group::select('alias')->where('id',$request->main_group_id)->first();
            $maxSub = sprintf("%02d",($groupAlias->alias)).'001';
        }
        $request->merge(['alias' => $maxSub]);
        // dd($request->all());

        Subgroups::create($request->all());

        return redirect()
        ->back()
        ->with('success', 'Your message has been sent!');
    }

    public function subGroupUpdate(Request $request, $id=null){
        if ($request->isMethod('post')){
            // dd($request->all());
            $result=Subgroups::where('id',$id)->where('is_editable','!=', 0)->update($request->only(['main_group_id','name','is_active']));

            if($result){
                $msgtype='success';
                $msg='Update successfully.';
            }else{
                $msgtype='error';
                $msg='Update unsuccessfully.';
            }

            return redirect('setting/subgroup')->with($msgtype,$msg);
        }
        $unit = new Group();
        $allGroup = $unit->getAll();

        $subgroup = Subgroups::where('id',$request->id)->first();
        if($subgroup->is_editable === 0){
            exit('This "'.$subgroup->name.'" subgroup is not editable!');
        }
        // dd($subgroup);  
        return view('application.setting.subGroupUpdate', compact('allGroup','subgroup'));
    }

    public function subGroupUpdateAction(Request $request){
        $request->validate(
            [
                'main_group_id' => 'required',
                'name' => 'required|string|max:255|unique:group_sub',
            ],
            [
                'main_group_id.required' => 'Group is required',
                'name.required' => 'Name is required',
                'name.unique' => 'This name already exists.',
            ]
        );

        $maxSub = Subgroups::where('main_group_id',$request->main_group_id)->max('alias');
        if($maxSub) {
            $maxSub = sprintf("%05d",($maxSub + 1));
        }else{
            $groupAlias = Group::select('alias')->where('id',$request->main_group_id)->first();
            $maxSub = sprintf("%02d",($groupAlias->alias)).'001';
        }
        $request->merge(['alias' => $maxSub]);
        // dd($request->all());

        Subgroups::create($request->all());

        return redirect()
        ->back()
        ->with('success', 'Your message has been sent!');
    }

    public function voucherType(){
        $voucherTypes = new VoucherType();
        $voucherTypes = $voucherTypes->getAllVoucherTypes();
        // dd($voucherTypes);
        return view('application.setting.vouchertype', compact('voucherTypes'));
    }

    public function item(Request $request){
        $unit = new Unit();
        $allUnits = $unit->getAllUnits();
        $search = trim((string) $request->input('search', ''));
        $statusFilter = $request->input('status');

        $query = StockItem::with('unitDetail')
            ->withCount('variants')
            ->withSum('variants as total_variant_stock', 'stock_quantity')
            ->orderBy('name', 'ASC')
            ->orderBy('alias', 'ASC');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('name_bn', 'like', '%' . $search . '%');
            });
        }

        if ($statusFilter !== null && $statusFilter !== '') {
            $query->where('status', (int) $statusFilter);
        }

        $stockItem = $query->paginate(25);
        return view('application.setting.item', compact('stockItem', 'allUnits', 'search', 'statusFilter'));
    }

    public function itemUpdate(Request $request, $id=null){
        if ($request->isMethod('post')){
            $request->validate(
                [
                    'name' => 'required|string|max:255',
                    'name_bn' => 'nullable|string|max:255',
                    'unit' => 'required|integer|exists:units,id',
                    'status' => 'required|in:0,1',
                ],
                [
                    'name.required' => 'Item name is required.',
                    'unit.required' => 'Unit is required.',
                    'unit.exists' => 'Please select a valid unit.',
                    'status.required' => 'Status is required.',
                ]
            );

            $data = [
                'name' => trim((string) $request->input('name')),
                'name_bn' => $request->filled('name_bn') ? trim((string) $request->input('name_bn')) : null,
                'unit' => (int) $request->input('unit'),
                'status' => (int) $request->input('status', 1),
            ];

            $result = StockItem::where('id', $id)->update($data);

            if($result !== false){
                $msgtype='success';
                $msg='Item updated successfully.';
            }else{
                $msgtype='error';
                $msg='Update unsuccessfully.';
            }

            return redirect('setting/item')->with($msgtype,$msg);
        }

        $unit = new Unit();
        $allUnits = $unit->getAllUnits();
        $itemId = $id ?? $request->id;
        $item = StockItem::with(['unitDetail', 'variants.category', 'variants.layer2', 'variants.layer3', 'variants.layer4', 'variants.layer5'])
            ->where('id', $itemId)
            ->firstOrFail();

        return view('application.setting.item-update', compact('item', 'allUnits'));
    }

    // Items Category & Items Sub Category
    public function itemCategory(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $query = Category::withCount(['subCategories', 'stockItems'])->orderBy('name', 'ASC');
        if ($search !== '') {
            $query->where('name', 'like', '%' . $search . '%');
        }
        $categories = $query->paginate(50);

        return view('application.setting.itemCategoryList', compact('categories', 'search'));
    }

    public function itemCategoryCreate(Request $request)
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);
        $request->validate(
            [
                'name' => 'required|string|max:255|unique:category,name',
            ],
            [
                'name.required' => 'Category name is required.',
                'name.unique' => 'This category name already exists.',
            ]
        );

        $category = Category::create([
            'name' => $request->name,
        ]);

        session()->flash('success', 'Items Category created successfully.');

        return response()->json([
            'status' => true,
            'message' => 'Items Category created successfully.',
            'data' => $category,
        ]);
    }

    public function itemCategoryUpdate(Request $request)
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);
        $request->validate(
            [
                'id' => 'required|integer|exists:category,id',
                'name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('category', 'name')->ignore($request->id),
                ],
            ],
            [
                'name.required' => 'Category name is required.',
                'name.unique' => 'This category name already exists.',
            ]
        );

        $category = Category::findOrFail($request->id);
        $category->update([
            'name' => $request->name,
        ]);

        session()->flash('success', 'Items Category updated successfully.');

        return response()->json([
            'status' => true,
            'message' => 'Items Category updated successfully.',
            'data' => $category,
        ]);
    }

    public function itemCategoryDelete($id)
    {
        $category = Category::findOrFail($id);

        if ($category->subCategories()->exists()) {
            return redirect()->back()->with('error', 'Cannot delete this category because it has sub category / variant layers.');
        }

        if ($category->variants()->exists()) {
            return redirect()->back()->with('error', 'Cannot delete this category because it is assigned to item variants.');
        }

        if ($category->stockItems()->exists()) {
            return redirect()->back()->with('error', 'Cannot delete this category because it is assigned to stock items.');
        }

        $category->delete();

        return redirect()->back()->with('success', 'Items Category deleted successfully.');
    }

    public function itemSubCategory(Request $request)
    {
        $categoryId = $request->input('category_id');
        $levelFilter = $request->input('level');
        $search = trim((string) $request->input('search', ''));
        $categories = Category::orderBy('name', 'ASC')->pluck('name', 'id');

        $allNodesQuery = ItemSubCategory::with(['category', 'parent.parent.parent'])
            ->withCount('children')
            ->orderBy('category_id', 'ASC')
            ->orderBy('level', 'ASC')
            ->orderBy('name', 'ASC');

        if (!empty($categoryId)) {
            $allNodesQuery->where('category_id', (int) $categoryId);
        }

        $allNodes = $allNodesQuery->get();

        // Count variants referencing each node across any layer column (layer_2_id..layer_5_id)
        $variantCounts = [];
        $allVariants = StockItemVariant::select('layer_2_id', 'layer_3_id', 'layer_4_id', 'layer_5_id')->get();
        foreach ($allVariants as $v) {
            foreach (['layer_2_id', 'layer_3_id', 'layer_4_id', 'layer_5_id'] as $col) {
                if (!empty($v->$col)) {
                    $variantCounts[$v->$col] = ($variantCounts[$v->$col] ?? 0) + 1;
                }
            }
        }

        // Group by parent_id per category and flatten in DFS order
        $byParent = [];
        foreach ($allNodes as $node) {
            $node->variants_count = $variantCounts[$node->id] ?? 0;
            $key = $node->parent_id ?: 0;
            $byParent[$key][] = $node;
        }

        $orderedNodes = collect();
        $traverse = function ($parentId) use (&$traverse, &$byParent, &$orderedNodes) {
            if (empty($byParent[$parentId])) {
                return;
            }
            foreach ($byParent[$parentId] as $node) {
                $orderedNodes->push($node);
                $traverse($node->id);
            }
        };
        $traverse(0);

        // Apply level/search filters after building hierarchy paths
        $filteredNodes = $orderedNodes->filter(function ($node) use ($levelFilter, $search) {
            if (!empty($levelFilter) && (int) $node->level !== (int) $levelFilter) {
                return false;
            }
            if ($search !== '') {
                $haystack = strtolower($node->name . ' ' . $node->hierarchy_path);
                if (strpos($haystack, strtolower($search)) === false) {
                    return false;
                }
            }
            return true;
        })->values();

        // Manual pagination so hierarchical ordering is preserved
        $perPage = 50;
        $page = max(1, (int) $request->input('page', 1));
        $subCategories = new \Illuminate\Pagination\LengthAwarePaginator(
            $filteredNodes->forPage($page, $perPage)->values(),
            $filteredNodes->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('application.setting.itemSubCategoryList', compact(
            'subCategories',
            'categories',
            'categoryId',
            'levelFilter',
            'search'
        ));
    }

    public function itemSubCategoryCreate(Request $request)
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);
        $parentId = $request->filled('parent_id') ? (int) $request->input('parent_id') : null;

        $request->validate(
            [
                'category_id' => 'required|integer|exists:category,id',
                'parent_id' => 'nullable|integer|exists:item_sub_categories,id',
                'name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('item_sub_categories', 'name')->where(function ($query) use ($request, $parentId) {
                        $query->where('category_id', (int) $request->category_id);
                        if ($parentId) {
                            $query->where('parent_id', $parentId);
                        } else {
                            $query->whereNull('parent_id');
                        }
                        return $query;
                    }),
                ],
                'is_active' => 'nullable|in:0,1',
            ],
            [
                'category_id.required' => 'Items Category (Layer 1) is required.',
                'category_id.exists' => 'Selected Items Category is invalid.',
                'name.required' => 'Layer / Sub Category name is required.',
                'name.unique' => 'This name already exists under the selected parent.',
            ]
        );

        $level = 2;
        if ($parentId) {
            $parent = ItemSubCategory::findOrFail($parentId);
            if ((int) $parent->category_id !== (int) $request->category_id) {
                return response()->json([
                    'message' => 'Parent layer does not belong to the selected category.',
                    'errors' => ['parent_id' => ['Parent layer does not belong to the selected category.']],
                ], 422);
            }
            $level = (int) $parent->level + 1;
            if ($level > 5) {
                return response()->json([
                    'message' => 'Maximum depth of 5 layers reached.',
                    'errors' => ['parent_id' => ['Maximum category hierarchy depth is 5 layers (Category + 4 sub-layers).']],
                ], 422);
            }
        }

        $subCategory = ItemSubCategory::create([
            'category_id' => (int) $request->category_id,
            'parent_id' => $parentId,
            'level' => $level,
            'name' => $request->name,
            'is_active' => $request->input('is_active', 1),
        ]);

        session()->flash('success', "Layer {$level} node created successfully.");

        return response()->json([
            'status' => true,
            'message' => "Layer {$level} node created successfully.",
            'data' => $subCategory,
        ]);
    }

    public function itemSubCategoryUpdate(Request $request)
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);
        $nodeId = (int) $request->input('id');
        $parentId = $request->filled('parent_id') ? (int) $request->input('parent_id') : null;

        $request->validate(
            [
                'id' => 'required|integer|exists:item_sub_categories,id',
                'category_id' => 'required|integer|exists:category,id',
                'parent_id' => 'nullable|integer|exists:item_sub_categories,id',
                'name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('item_sub_categories', 'name')
                        ->where(function ($query) use ($request, $parentId) {
                            $query->where('category_id', (int) $request->category_id);
                            if ($parentId) {
                                $query->where('parent_id', $parentId);
                            } else {
                                $query->whereNull('parent_id');
                            }
                            return $query;
                        })
                        ->ignore($nodeId),
                ],
                'is_active' => 'required|in:0,1',
            ],
            [
                'category_id.required' => 'Items Category (Layer 1) is required.',
                'category_id.exists' => 'Selected Items Category is invalid.',
                'name.required' => 'Layer / Sub Category name is required.',
                'name.unique' => 'This name already exists under the selected parent.',
            ]
        );

        $subCategory = ItemSubCategory::findOrFail($nodeId);

        if ($parentId === $nodeId) {
            return response()->json([
                'message' => 'A layer cannot be its own parent.',
                'errors' => ['parent_id' => ['A layer cannot be its own parent.']],
            ], 422);
        }

        // Prevent circular reference and validate depth <= 5 including descendants
        $newLevel = 2;
        if ($parentId) {
            $parent = ItemSubCategory::findOrFail($parentId);
            if ((int) $parent->category_id !== (int) $request->category_id) {
                return response()->json([
                    'message' => 'Parent layer does not belong to the selected category.',
                    'errors' => ['parent_id' => ['Parent layer does not belong to the selected category.']],
                ], 422);
            }

            $cursor = $parent;
            $guard = 0;
            while ($cursor && $guard < 10) {
                if ((int) $cursor->id === $nodeId) {
                    return response()->json([
                        'message' => 'Circular parent selection is not allowed.',
                        'errors' => ['parent_id' => ['Cannot move a layer under one of its own descendants.']],
                    ], 422);
                }
                $cursor = $cursor->parent;
                $guard++;
            }

            $newLevel = (int) $parent->level + 1;
        }

        $maxChildOffset = $this->getMaxDescendantDepth($nodeId);
        if (($newLevel + $maxChildOffset) > 5) {
            return response()->json([
                'message' => 'Maximum depth of 5 layers exceeded.',
                'errors' => ['parent_id' => ['Moving here would exceed the maximum 5-layer depth for child layers.']],
            ], 422);
        }

        DB::transaction(function () use ($subCategory, $request, $parentId, $newLevel) {
            $subCategory->update([
                'category_id' => (int) $request->category_id,
                'parent_id' => $parentId,
                'level' => $newLevel,
                'name' => $request->name,
                'is_active' => (int) $request->is_active,
            ]);

            $this->cascadeCategoryAndLevel($subCategory->id, (int) $request->category_id, $newLevel);
        });

        session()->flash('success', 'Category layer updated successfully.');

        return response()->json([
            'status' => true,
            'message' => 'Category layer updated successfully.',
            'data' => $subCategory->fresh(),
        ]);
    }

    protected function getMaxDescendantDepth(int $nodeId): int
    {
        $children = ItemSubCategory::where('parent_id', $nodeId)->pluck('id');
        if ($children->isEmpty()) {
            return 0;
        }
        $max = 0;
        foreach ($children as $childId) {
            $d = 1 + $this->getMaxDescendantDepth((int) $childId);
            if ($d > $max) {
                $max = $d;
            }
        }
        return $max;
    }

    protected function cascadeCategoryAndLevel(int $parentId, int $categoryId, int $parentLevel): void
    {
        $children = ItemSubCategory::where('parent_id', $parentId)->get();
        foreach ($children as $child) {
            $childLevel = $parentLevel + 1;
            $child->update([
                'category_id' => $categoryId,
                'level' => $childLevel,
            ]);
            $this->cascadeCategoryAndLevel($child->id, $categoryId, $childLevel);
        }
    }

    public function itemSubCategoryDelete($id)
    {
        $subCategory = ItemSubCategory::findOrFail($id);

        if ($subCategory->children()->exists()) {
            return redirect()->back()->with('error', 'Cannot delete this layer because it has child layers.');
        }

        if ($subCategory->layerVariants()->exists()) {
            return redirect()->back()->with('error', 'Cannot delete this layer because it is assigned to item variants.');
        }

        if ($subCategory->stockItems()->exists()) {
            return redirect()->back()->with('error', 'Cannot delete this layer because it is assigned to stock items.');
        }

        $subCategory->delete();

        return redirect()->back()->with('success', 'Category layer deleted successfully.');
    }

    // Manufacturer
    public function manufacturer(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $query = Manufacturer::withCount('stockItems')->orderBy('name', 'ASC');
        if ($search !== '') {
            $query->where('name', 'like', '%' . $search . '%');
        }
        $manufacturers = $query->paginate(50);

        return view('application.setting.manufacturerList', compact('manufacturers', 'search'));
    }

    public function manufacturerCreate(Request $request)
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);
        $request->validate(
            [
                'name' => 'required|string|max:255|unique:manufacturer,name',
            ],
            [
                'name.required' => 'Manufacturer name is required.',
                'name.unique' => 'This manufacturer name already exists.',
            ]
        );

        $manufacturer = Manufacturer::create([
            'name' => $request->name,
        ]);

        session()->flash('success', 'Manufacturer created successfully.');

        return response()->json([
            'status' => true,
            'message' => 'Manufacturer created successfully.',
            'data' => $manufacturer,
        ]);
    }

    public function manufacturerUpdate(Request $request)
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);
        $request->validate(
            [
                'id' => 'required|integer|exists:manufacturer,id',
                'name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('manufacturer', 'name')->ignore($request->id),
                ],
            ],
            [
                'name.required' => 'Manufacturer name is required.',
                'name.unique' => 'This manufacturer name already exists.',
            ]
        );

        $manufacturer = Manufacturer::findOrFail($request->id);
        $manufacturer->update([
            'name' => $request->name,
        ]);

        session()->flash('success', 'Manufacturer updated successfully.');

        return response()->json([
            'status' => true,
            'message' => 'Manufacturer updated successfully.',
            'data' => $manufacturer,
        ]);
    }

    public function manufacturerDelete($id)
    {
        $manufacturer = Manufacturer::findOrFail($id);

        if ($manufacturer->stockItems()->exists()) {
            return redirect()->back()->with('error', 'Cannot delete this manufacturer because it is assigned to stock items.');
        }

        $manufacturer->delete();

        return redirect()->back()->with('success', 'Manufacturer deleted successfully.');
    }



    // work-name

    public function workName(){
        $data = WorkName::with('Ledger')->orderBy('name','ASC')->paginate(50);
        // dd($data);
        return view('application.setting.workname.list', compact('data'));
    }

    public function workNameCreate(){
        // $unit = new Ledger();
        $ledgers = Ledger::orderBy('name',"ASC")->get()->pluck('name','id');
        // $allGroup = $unit->getAll();
        return view('application.setting.workname.create', compact('ledgers'));
    }

    public function workNameCreateAction(Request $request){
        $request->validate(
            [
                'debit_head' => 'required',
                'name' => 'required|string|max:255|unique:work_names',
            ],
            [
                'debit_head.required' => 'Ledger is required',
                'name.required' => 'Name is required',
                'name.unique' => 'This name already exists.',
            ]
        );

        // dd($request->all());
        WorkName::create($request->all());

        return redirect()
        ->back()
        ->with('success', 'Your message has been sent!');
    }

    public function workNameInstant(Request $request){
        $request->validate(
            [
                'debit_head' => 'required',
                'name' => 'required|string|max:255|unique:work_names',
            ],
            [
                'debit_head.required' => 'Ledger is required',
                'name.required' => 'Name is required',
                'name.unique' => 'This name already exists.',
            ]
        );

        // dd($request->all());
        $data = WorkName::create([
            'name' => $request->name,
            'debit_head' => $request->debit_head
        ]);

        return response()->json([
            'id' => $data->id,
            'name' => $data->name
        ]);
    }

    public function workNameUpdate(Request $request, $id=null){
        if ($request->isMethod('post')){
            // dd($request->all());
            $result=WorkName::where('id',$id)
              ->update($request->except(['_token']));

            if($result){
                $msgtype='success';
                $msg='Update successfully.';
            }else{
                $msgtype='error';
                $msg='Update unsuccessfully.';
            }

            return redirect('setting/work-name')->with($msgtype,$msg);
        }

        $ledgers = Ledger::orderBy('name',"ASC")->get()->pluck('name','id');

        $data = WorkName::where('id',$request->id)->first();

        // dd($data);  
        return view('application.setting.workname.update', compact('ledgers','data'));
    }

    public function workNameUpdateAction(Request $request){
        $request->validate(
            [
                'main_group_id' => 'required',
                'name' => 'required|string|max:255|unique:group_sub',
            ],
            [
                'main_group_id.required' => 'Group is required',
                'name.required' => 'Name is required',
            ]
        );

        $maxSub = Subgroups::where('main_group_id',$request->main_group_id)->max('alias');
        if($maxSub) {
            $maxSub = sprintf("%05d",($maxSub + 1));
        }else{
            $groupAlias = Group::select('alias')->where('id',$request->main_group_id)->first();
            $maxSub = sprintf("%02d",($groupAlias->alias)).'001';
        }
        $request->merge(['alias' => $maxSub]);
        // dd($request->all());

        Subgroups::create($request->all());

        return redirect()
        ->back()
        ->with('success', 'Your message has been sent!');
    }
    // work-name--/--

    // /master_size

    public function masterSize(){
        $data = MasterSize::orderBy('name','ASC')->paginate(50);
        // dd($data);
        return view('application.setting.masterSizeList', compact('data'));
    }

    public function masterSizeCreate(Request $request){
        $request->validate(
            [
                'name' => 'required|unique:master_sizes,name',
                'name_bn' => 'required|string|max:255',
            ],
            [
                'name.required' => 'Group is required',
                'name.unique' => 'This name already exists.',
                'name_bn.required' => 'Name Bn is required',
            ]
        );
        MasterSize::create($request->all());

        return response()->json([
            'message' => 'Successfully updated!'
        ]);
        /*
        return redirect()
        ->back()
        ->with('success', 'Your message has been sent!');*/
    }

    public function masterSizeUpdate(Request $request){
        // dd($request->all());
        $request->validate(
            [
                'name' => 'required|unique:master_sizes,name,'.$request->id,
                'name_bn' => 'required|string|max:255',
            ],
            [
                'name.required' => 'Group is required',
                'name.unique' => 'This name already exists.',
                'name_bn.required' => 'Name Bn is required',
            ]
        );
       
        MasterSize::where('id',$request->id)->update([
            'name'=>$request->name,
            'name_bn'=>$request->name_bn
        ]);
        return response()->json([
            'message' => 'Successfully updated!'
        ]);
        /*return redirect()
        ->back()
        ->with('success', 'Your message has been sent!');*/
    }
    // /master_size--/--
    // basicColor

    public function masterColor(){
        $data = MasterColor::orderBy('name','ASC')->paginate(50);
        // dd($data);
        return view('application.setting.masterColorList', compact('data'));
    }

    public function masterColorCreate(Request $request){
        $request->validate(
            [
                'name' => 'required|unique:master_colors,name',
                'name_bn' => 'required|string|max:255',
            ],
            [
                'name.required' => 'Name is required',
                'name.unique' => 'This name already exists.',
                'name_bn.required' => 'Name Bn is required',
            ]
        );
        MasterColor::create($request->all());

        return response()->json([
            'status' => true,
            'message' => 'Updated successfully.'
        ]);
        /*
        return redirect()
        ->back()
        ->with('success', 'Your message has been sent!');*/
    }
    // work-name--/--


    // /master_weight
    public function masterWeight(){
        $data = MasterWeight::orderBy('name','ASC')->paginate(50);
        // dd($data);
        return view('application.setting.masterWeightList', compact('data'));
    }

    public function masterWeightCreate(Request $request){
        $request->validate(
            [
                'name' => 'required|unique:master_weights,name',
                'name_bn' => 'required|string|max:255',
            ],
            [
                'name.required' => 'Group is required',
                'name.unique' => 'This name already exists.',
                'name_bn.required' => 'Name is required',
            ]
        );
        MasterWeight::create($request->all());
        return response()->json([
            'status' => true,
            'message' => 'Updated successfully.'
        ]);
        /*return redirect()
        ->back()
        ->with('success', 'Your message has been sent!');*/
    }
    // /master_weight--/--

    // /master_paper
    public function masterPaper(){
        $data = MasterPaper::orderBy('name','ASC')->paginate(50);
        // dd($data);
        return view('application.setting.masterPaperList', compact('data'));
    }

    public function masterPaperCreate(Request $request){
        $request->validate(
            [
                'name' => 'required|unique:master_papers,name',
                'name_bn' => 'required|string|max:255',
            ],
            [
                'name.required' => 'Name is required',
                'name.unique' => 'This name already exists.',
                'name_bn.required' => 'Name is required',
            ]
        );
        MasterPaper::create($request->all());
        return response()->json([
            'status' => true,
            'message' => 'Updated successfully.'
        ]);
        /*return redirect()
        ->back()
        ->with('success', 'Your message has been sent!');*/
    }
    // /master_paper--/--

    // /master_paper
    public function masterLamination(){
        $data = MasterLamination::orderBy('name','ASC')->paginate(50);
        // dd($data);
        return view('application.setting.masterLaminationList', compact('data'));
    }

    public function masterLaminationCreate(Request $request){
        $request->validate(
            [
                'name' => 'required|unique:master_laminations,name',
                'name_bn' => 'required|string|max:255',
            ],
            [
                'name.required' => 'Group is required',
                'name.unique' => 'This name already exists.',
                'name_bn.required' => 'Name is required',
            ]
        );
        MasterLamination::create($request->all());

        return response()->json([
            'status' => true,
            'message' => 'Updated successfully.'
        ]);
    }
    // /master_paper--/--

    // Common update
    public function update(Request $request){
        $modelClass = "App\\Models\\Master" . ucfirst($request->type);
        $model = new $modelClass;
        return $this->commonUpdate($request, $model);
    }
    protected function commonUpdate(Request $request, $model){
        $id = $request->id;
        $request->validate([
            'name' => [
                'required',
                Rule::unique($model->getTable(), 'name')->ignore($id),
            ],
            'name_bn' => 'required|string|max:255',
        ]);

        $record = $model::findOrFail($id);
        // dd($record);
        $record->update([
            'name'    => $request->name,
            'name_bn' => $request->name_bn,
            'status'  => $request->status ?? 1,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Updated successfully.'
        ]);
    }
    
}
