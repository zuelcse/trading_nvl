@extends('layouts/contentNavbarLayout')

@section('title', 'Item Variants - ' . $item->name)

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-12">

            <!-- Basic Item Summary Card -->
            <div class="card mb-3">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h5 class="mb-1">
                            {{ $item->name }}
                            @if($item->name_bn)
                                <small class="text-muted">({{ $item->name_bn }})</small>
                            @endif
                        </h5>
                        <div class="d-flex flex-wrap gap-3 small text-muted">
                            <span><strong>Unit:</strong> {{ $item->unitDetail->name ?? '-' }}</span>
                            <span>
                                <strong>Status:</strong>
                                @if((int)($item->status ?? 1) === 1)
                                    <span class="badge bg-label-success">Active</span>
                                @else
                                    <span class="badge bg-label-secondary">Inactive</span>
                                @endif
                            </span>
                            <span><strong>Total Variant Stock:</strong> {{ number_format((float)$variants->sum('stock_quantity'), 2) }} {{ $item->unitDetail->name ?? '' }}</span>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ url('setting/item-update/' . $item->id) }}" class="btn btn-outline-primary btn-sm">
                            <i class="bx bx-edit me-1"></i> Edit Basic Info
                        </a>
                        <a href="{{ route('setting-item-sub-category') }}" class="btn btn-outline-info btn-sm" target="_blank">
                            <i class="bx bx-sitemap me-1"></i> Manage Category Layers
                        </a>
                        <a href="{{ route('setting-item') }}" class="btn btn-outline-secondary btn-sm">
                            Back to Items
                        </a>
                    </div>
                </div>
            </div>

            @include('alerts.alert')

            <!-- Add New Variant Form -->
            <div class="card mb-4">
                <div class="card-header bg-light py-2">
                    <h6 class="mb-0 fw-bold text-primary"><i class="bx bx-plus-circle me-1"></i> Add Variant (2 to 5 Category Layers)</h6>
                </div>
                <div class="card-body pt-3">
                    <form method="POST" action="{{ route('stockitem-variants-store', $item->id) }}" id="addVariantForm">
                        @csrf
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label class="form-label">Category (Layer 1) <span class="text-danger">*</span></label>
                                <select name="category_id" id="add_category_id" class="form-select form-select-sm" required>
                                    <option value="">-- Select Category --</option>
                                    @foreach($categories as $catId => $catName)
                                        <option value="{{ $catId }}" {{ (string)old('category_id') === (string)$catId ? 'selected' : '' }}>{{ $catName }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label">Layer 2 <span class="text-danger">*</span></label>
                                <select name="layer_2_id" id="add_layer_2_id" class="form-select form-select-sm" required>
                                    <option value="">-- Select Layer 2 --</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-4 d-none" id="add_l3_box">
                                <label class="form-label">Layer 3 (Optional)</label>
                                <select name="layer_3_id" id="add_layer_3_id" class="form-select form-select-sm">
                                    <option value="">-- Select Layer 3 --</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-4 d-none" id="add_l4_box">
                                <label class="form-label">Layer 4 (Optional)</label>
                                <select name="layer_4_id" id="add_layer_4_id" class="form-select form-select-sm">
                                    <option value="">-- Select Layer 4 --</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-4 d-none" id="add_l5_box">
                                <label class="form-label">Layer 5 (Optional)</label>
                                <select name="layer_5_id" id="add_layer_5_id" class="form-select form-select-sm">
                                    <option value="">-- Select Layer 5 --</option>
                                </select>
                            </div>

                            <div class="col-12 col-md-4">
                                <label class="form-label">Variant Label / Spec (Optional)</label>
                                <input type="text" name="variant_name" class="form-control form-control-sm" value="{{ old('variant_name') }}" placeholder="e.g. Standard / 220V / Black" />
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label">Manufacturer</label>
                                <select name="manufacturer_id" class="form-select form-select-sm">
                                    <option value="">-- Select Manufacturer --</option>
                                    @foreach($manufacturers as $mId => $mName)
                                        <option value="{{ $mId }}" {{ (string)old('manufacturer_id') === (string)$mId ? 'selected' : '' }}>{{ $mName }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label">Barcode</label>
                                <input type="text" name="barcode" class="form-control form-control-sm" value="{{ old('barcode') }}" placeholder="Enter Unique Barcode" />
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Part No</label>
                                <input type="text" name="part_no" class="form-control form-control-sm" value="{{ old('part_no') }}" placeholder="Part No" />
                            </div>
                            <div class="col-12 col-md-2">
                                <label class="form-label">Purchase Rate</label>
                                <input type="number" step="0.01" min="0" name="purchase_rate" class="form-control form-control-sm text-end" value="{{ old('purchase_rate', 0) }}" />
                            </div>
                            <div class="col-12 col-md-2">
                                <label class="form-label">Sales Rate</label>
                                <input type="number" step="0.01" min="0" name="sales_rate" class="form-control form-control-sm text-end" value="{{ old('sales_rate', 0) }}" />
                            </div>
                            <div class="col-12 col-md-2">
                                <label class="form-label">Opening Stock Qty</label>
                                <input type="number" step="0.01" min="0" name="opening_stock" class="form-control form-control-sm text-end" value="{{ old('opening_stock', 0) }}" />
                            </div>
                            <div class="col-12 col-md-2">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select form-select-sm">
                                    <option value="1" selected>Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-1 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary btn-sm w-100">Add</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Variants Table -->
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h6 class="mb-0">Configured Variants ({{ $variants->count() }})</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive text-nowrap">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Layers</th>
                                    <th>Category Path</th>
                                    <th>Variant Label</th>
                                    <th>Barcode / Part No</th>
                                    <th>Manufacturer</th>
                                    <th class="text-end">Purchase Rate</th>
                                    <th class="text-end">Sales Rate</th>
                                    <th class="text-end">Opening</th>
                                    <th class="text-end">Stock Qty</th>
                                    <th>Status</th>
                                    <th style="width: 150px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($variants as $idx => $v)
                                    <tr>
                                        <td>{{ $idx + 1 }}</td>
                                        <td class="text-center">
                                            <span class="badge bg-label-primary">{{ $v->layer_depth }} Layers</span>
                                        </td>
                                        <td class="text-wrap">{{ $v->category_path ?: '-' }}</td>
                                        <td>{{ $v->variant_name ?: '-' }}</td>
                                        <td>
                                            @if($v->barcode) <div><small class="text-muted">BC:</small> {{ $v->barcode }}</div> @endif
                                            @if($v->part_no) <div><small class="text-muted">PN:</small> {{ $v->part_no }}</div> @endif
                                            @if(!$v->barcode && !$v->part_no) - @endif
                                        </td>
                                        <td>{{ $v->manufacturer->name ?? '-' }}</td>
                                        <td class="text-end">{{ number_format((float)$v->purchase_rate, 2) }}</td>
                                        <td class="text-end">{{ number_format((float)$v->sales_rate, 2) }}</td>
                                        <td class="text-end">{{ number_format((float)$v->opening_stock, 2) }}</td>
                                        <td class="text-end fw-bold {{ $v->stock_quantity < 0 ? 'text-danger' : 'text-success' }}">
                                            {{ number_format((float)$v->stock_quantity, 2) }}
                                        </td>
                                        <td>
                                            @if($v->status)
                                                <span class="badge bg-label-success">Active</span>
                                            @else
                                                <span class="badge bg-label-secondary">Inactive</span>
                                            @endif
                                        </td>
                                        <td>
                                            <button type="button"
                                                    class="btn btn-sm btn-primary editVariantBtn"
                                                    data-id="{{ $v->id }}"
                                                    data-category-id="{{ $v->category_id }}"
                                                    data-l2="{{ $v->layer_2_id }}"
                                                    data-l3="{{ $v->layer_3_id }}"
                                                    data-l4="{{ $v->layer_4_id }}"
                                                    data-l5="{{ $v->layer_5_id }}"
                                                    data-variant-name="{{ $v->variant_name }}"
                                                    data-manufacturer-id="{{ $v->manufacturer_id }}"
                                                    data-barcode="{{ $v->barcode }}"
                                                    data-part-no="{{ $v->part_no }}"
                                                    data-purchase-rate="{{ $v->purchase_rate }}"
                                                    data-sales-rate="{{ $v->sales_rate }}"
                                                    data-opening-stock="{{ $v->opening_stock }}"
                                                    data-stock-quantity="{{ $v->stock_quantity }}"
                                                    data-status="{{ $v->status }}"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editVariantModal">
                                                Edit
                                            </button>
                                            <form action="{{ route('stockitem-variants-delete', $v->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this variant?');">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="12" class="text-center text-muted py-4">No variants added yet. Use the form above to add a variant.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Edit Variant Modal -->
<div class="modal fade" id="editVariantModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Variant</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="editVariantForm" action="">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label">Category (Layer 1) <span class="text-danger">*</span></label>
                            <select name="category_id" id="edit_category_id" class="form-select form-select-sm" required>
                                <option value="">-- Select Category --</option>
                                @foreach($categories as $catId => $catName)
                                    <option value="{{ $catId }}">{{ $catName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label">Layer 2 <span class="text-danger">*</span></label>
                            <select name="layer_2_id" id="edit_layer_2_id" class="form-select form-select-sm" required>
                                <option value="">-- Select Layer 2 --</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-4 d-none" id="edit_l3_box">
                            <label class="form-label">Layer 3</label>
                            <select name="layer_3_id" id="edit_layer_3_id" class="form-select form-select-sm">
                                <option value="">-- Select Layer 3 --</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-4 d-none" id="edit_l4_box">
                            <label class="form-label">Layer 4</label>
                            <select name="layer_4_id" id="edit_layer_4_id" class="form-select form-select-sm">
                                <option value="">-- Select Layer 4 --</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-4 d-none" id="edit_l5_box">
                            <label class="form-label">Layer 5</label>
                            <select name="layer_5_id" id="edit_layer_5_id" class="form-select form-select-sm">
                                <option value="">-- Select Layer 5 --</option>
                            </select>
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label">Variant Label / Spec</label>
                            <input type="text" name="variant_name" id="edit_variant_name" class="form-control form-control-sm" />
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label">Manufacturer</label>
                            <select name="manufacturer_id" id="edit_manufacturer_id" class="form-select form-select-sm">
                                <option value="">-- Select Manufacturer --</option>
                                @foreach($manufacturers as $mId => $mName)
                                    <option value="{{ $mId }}">{{ $mName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label">Barcode</label>
                            <input type="text" name="barcode" id="edit_barcode" class="form-control form-control-sm" />
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label">Part No</label>
                            <input type="text" name="part_no" id="edit_part_no" class="form-control form-control-sm" />
                        </div>
                        <div class="col-12 col-md-3">
                            <label class="form-label">Purchase Rate</label>
                            <input type="number" step="0.01" min="0" name="purchase_rate" id="edit_purchase_rate" class="form-control form-control-sm text-end" />
                        </div>
                        <div class="col-12 col-md-3">
                            <label class="form-label">Sales Rate</label>
                            <input type="number" step="0.01" min="0" name="sales_rate" id="edit_sales_rate" class="form-control form-control-sm text-end" />
                        </div>
                        <div class="col-12 col-md-3">
                            <label class="form-label">Opening Stock</label>
                            <input type="number" step="0.01" min="0" name="opening_stock" id="edit_opening_stock" class="form-control form-control-sm text-end" />
                        </div>
                        <div class="col-12 col-md-3">
                            <label class="form-label">Current Stock Qty</label>
                            <input type="number" step="0.01" name="stock_quantity" id="edit_stock_quantity" class="form-control form-control-sm text-end" />
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label">Status</label>
                            <select name="status" id="edit_status" class="form-select form-select-sm">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Variant</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('page-script')
<script>
    function initCategoryCascade(prefix) {
        const $cat = $('#' + prefix + '_category_id');
        const $l2 = $('#' + prefix + '_layer_2_id');
        const $l3 = $('#' + prefix + '_layer_3_id');
        const $l4 = $('#' + prefix + '_layer_4_id');
        const $l5 = $('#' + prefix + '_layer_5_id');
        const $l3Box = $('#' + prefix + '_l3_box');
        const $l4Box = $('#' + prefix + '_l4_box');
        const $l5Box = $('#' + prefix + '_l5_box');

        function fetchLayer(catId, parentId, $target, placeholder) {
            $target.empty().append('<option value="">' + placeholder + '</option>');
            if (!catId) {
                return $.Deferred().resolve([]).promise();
            }
            const url = "{{ url('/sub-categories') }}/" + catId + (parentId ? "?parent_id=" + parentId : "");
            return $.getJSON(url, function (rows) {
                $.each(rows, function (_, row) {
                    $target.append(new Option(row.name, row.id));
                });
                return rows;
            });
        }

        function resetBelow(level) {
            if (level <= 2) {
                $l3.empty().append('<option value="">-- Select Layer 3 --</option>');
                $l3Box.addClass('d-none');
            }
            if (level <= 3) {
                $l4.empty().append('<option value="">-- Select Layer 4 --</option>');
                $l4Box.addClass('d-none');
            }
            if (level <= 4) {
                $l5.empty().append('<option value="">-- Select Layer 5 --</option>');
                $l5Box.addClass('d-none');
            }
        }

        function loadFull(catId, vals = {}) {
            resetBelow(2);
            fetchLayer(catId, null, $l2, '-- Select Layer 2 --').then(function () {
                if (vals.l2) {
                    $l2.val(String(vals.l2));
                    fetchLayer(catId, vals.l2, $l3, '-- Select Layer 3 --').then(function (rows3) {
                        if (rows3 && rows3.length > 0) $l3Box.removeClass('d-none');
                        if (vals.l3) {
                            $l3.val(String(vals.l3));
                            fetchLayer(catId, vals.l3, $l4, '-- Select Layer 4 --').then(function (rows4) {
                                if (rows4 && rows4.length > 0) $l4Box.removeClass('d-none');
                                if (vals.l4) {
                                    $l4.val(String(vals.l4));
                                    fetchLayer(catId, vals.l4, $l5, '-- Select Layer 5 --').then(function (rows5) {
                                        if (rows5 && rows5.length > 0) $l5Box.removeClass('d-none');
                                        if (vals.l5) {
                                            $l5.val(String(vals.l5));
                                        }
                                    });
                                }
                            });
                        }
                    });
                }
            });
        }

        $cat.on('change', function () {
            loadFull($(this).val(), {});
        });

        $l2.on('change', function () {
            const val = $(this).val();
            const catId = $cat.val();
            resetBelow(2);
            if (val) {
                fetchLayer(catId, val, $l3, '-- Select Layer 3 --').then(function (rows) {
                    if (rows && rows.length > 0) $l3Box.removeClass('d-none');
                });
            }
        });

        $l3.on('change', function () {
            const val = $(this).val();
            const catId = $cat.val();
            resetBelow(3);
            if (val) {
                fetchLayer(catId, val, $l4, '-- Select Layer 4 --').then(function (rows) {
                    if (rows && rows.length > 0) $l4Box.removeClass('d-none');
                });
            }
        });

        $l4.on('change', function () {
            const val = $(this).val();
            const catId = $cat.val();
            resetBelow(4);
            if (val) {
                fetchLayer(catId, val, $l5, '-- Select Layer 5 --').then(function (rows) {
                    if (rows && rows.length > 0) $l5Box.removeClass('d-none');
                });
            }
        });

        return { loadFull };
    }

    $(document).ready(function () {
        const addCascade = initCategoryCascade('add');
        const editCascade = initCategoryCascade('edit');

        @if(old('category_id'))
            addCascade.loadFull(@json(old('category_id')), {
                l2: @json(old('layer_2_id')),
                l3: @json(old('layer_3_id')),
                l4: @json(old('layer_4_id')),
                l5: @json(old('layer_5_id'))
            });
        @endif

        $(document).on('click', '.editVariantBtn', function () {
            const id = $(this).data('id');
            const catId = $(this).data('category-id');

            $('#editVariantForm').attr('action', "{{ url('/stockitem/variants') }}/" + id + "/update");
            $('#edit_category_id').val(String(catId || ''));
            $('#edit_variant_name').val($(this).data('variant-name') || '');
            $('#edit_manufacturer_id').val(String($(this).data('manufacturer-id') || ''));
            $('#edit_barcode').val($(this).data('barcode') || '');
            $('#edit_part_no').val($(this).data('part-no') || '');
            $('#edit_purchase_rate').val($(this).data('purchase-rate'));
            $('#edit_sales_rate').val($(this).data('sales-rate'));
            $('#edit_opening_stock').val($(this).data('opening-stock'));
            $('#edit_stock_quantity').val($(this).data('stock-quantity'));
            $('#edit_status').val(String($(this).data('status')));

            editCascade.loadFull(catId, {
                l2: $(this).data('l2') || '',
                l3: $(this).data('l3') || '',
                l4: $(this).data('l4') || '',
                l5: $(this).data('l5') || ''
            });
        });
    });
</script>
@endsection
