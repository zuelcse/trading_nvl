<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\StockItem;
use App\Models\Unit;

class StockItemController extends Controller
{
    public function index(Request $request)
    {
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
        return view('application.stockItem.index', compact('stockItem', 'allUnits', 'search', 'statusFilter'));
    }

    public function getStockItem(Request $request, $id)
    {
        $item = StockItem::with([
            'unitDetail',
            'activeVariants.category',
            'activeVariants.layer2',
            'activeVariants.layer3',
            'activeVariants.layer4',
            'activeVariants.layer5',
        ])->where('id', $request->id)->first();

        if (!$item) {
            return response()->json([]);
        }

        $payload = $item->toArray();
        $payload['unit_name'] = $item->unitDetail->name ?? '';
        $payload['variants'] = $item->activeVariants->map(function ($v) use ($item) {
            return [
                'id' => $v->id,
                'item_id' => $v->item_id,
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
        })->values()->all();

        return response()->json($payload);
    }

    public function create()
    {
        $unit = new Unit();
        $allUnits = $unit->getAllUnits();
        return view('application.stockItem.create', compact('allUnits'));
    }

    public function createAction(Request $request)
    {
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
                'unit.integer' => 'Please select a valid unit.',
                'status.required' => 'Status is required.',
            ]
        );

        $item = StockItem::create([
            'name' => trim((string) $request->input('name')),
            'name_bn' => $request->filled('name_bn') ? trim((string) $request->input('name_bn')) : null,
            'unit' => (int) $request->input('unit'),
            'status' => (int) $request->input('status', 1),
            'salesRate' => 0,
            'purchaseRate' => 0,
            'quantity' => 0,
        ]);

        if ($request->input('action') === 'save_and_variants') {
            return redirect()
                ->route('stockitem-variants', $item->id)
                ->with('success', 'Item created! Now add variants (2 to 5 category layers) with rate and stock.');
        }

        return redirect()
            ->route('setting-item')
            ->with('success', 'Item created successfully!');
    }

    public function update($id = null)
    {
        $unit = new Unit();
        $allUnits = $unit->getAllUnits();
        $item = StockItem::with(['unitDetail', 'variants.category', 'variants.layer2', 'variants.layer3', 'variants.layer4', 'variants.layer5'])
            ->findOrFail($id);

        return view('application.setting.item-update', compact('allUnits', 'item'));
    }

    public function editAction(Request $request, $id = null)
    {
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
                'status.required' => 'Status is required.',
            ]
        );

        $stockItem = StockItem::findOrFail($id);
        $stockItem->update([
            'name' => trim((string) $request->input('name')),
            'name_bn' => $request->filled('name_bn') ? trim((string) $request->input('name_bn')) : null,
            'unit' => (int) $request->input('unit'),
            'status' => (int) $request->input('status', 1),
        ]);

        return redirect()
            ->route('stockitem-variants', $stockItem->id)
            ->with('success', 'Item basic information updated successfully!');
    }

    public function importAction($id = null)
    {
        $stockItem = StockItem::findOrFail($id);

        $unit = new Unit();
        $allUnits = $unit->getAllUnits();

        $xml = <<<XML
  <ENVELOPE>
    <HEADER>
        <TALLYREQUEST>Import Data</TALLYREQUEST>
    </HEADER>
    <BODY>
        <IMPORTDATA>
            <REQUESTDESC>
                <REPORTNAME>All Masters</REPORTNAME>
            </REQUESTDESC>
            <REQUESTDATA>
                <TALLYMESSAGE xmlns:UDF="TallyUDF">
                    <STOCKITEM NAME="{$stockItem->name}" ACTION="Create">
                        <NAME.LIST>
                            <NAME>{$stockItem->name}</NAME>
                        </NAME.LIST>
                        <PARENT/>
                        <CATEGORY/>
                        <TAXCLASSIFICATIONNAME/>
                        <COSTINGMETHOD>{$stockItem->costingMethod}</COSTINGMETHOD>
                        <VALUATIONMETHOD>{$stockItem->valuationMethod}</VALUATIONMETHOD>
                        <BASEUNITS>{$allUnits[$stockItem->baseUnits]}</BASEUNITS>
                        <ADDITIONALUNITS/>
                        <CONVERSION/>
                        <OPENINGBALANCE>{$stockItem->openingBalance} {$allUnits[$stockItem->baseUnits]}</OPENINGBALANCE>
                        <OPENINGVALUE>{$stockItem->openingValue}</OPENINGVALUE>
                        <OPENINGRATE>{$stockItem->openingRate}</OPENINGRATE>
                    </STOCKITEM>
                </TALLYMESSAGE>
            </REQUESTDATA>
        </IMPORTDATA>
    </BODY>
</ENVELOPE>
XML;

        $tallyURL = 'http://localhost:9000';
        $ch = curl_init($tallyURL);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: text/xml']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $xml);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);

        return json_encode($response);
    }
}
