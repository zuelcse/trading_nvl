@extends('layouts/contentNavbarLayout')

@section('title', 'Item Update')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-11">
            <div class="card mb-4">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h5 class="mb-0">{{ __('Edit Item Basic Information') }}</h5>
                        <small class="text-muted">Manage Name, Name Bn, Unit, and Status. Variants hold Category layers, Rates, and Stock.</small>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('stockitem-variants', $item->id) }}" class="btn btn-info btn-sm">
                            <i class="bx bx-layer me-1"></i> Manage Variants ({{ $item->variants->count() }})
                        </a>
                        <a href="{{ route('setting-item') }}" class="btn btn-outline-secondary btn-sm">Back to Items</a>
                    </div>
                </div>
                <div class="card-body">
                    @include('alerts.alert')
                    <form method="POST" action="{{ url('/setting/item-update/'.$item->id) }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-12 col-sm-6">
                                <label class="form-label" for="basic-default-name">Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="basic-default-name" name="name" placeholder="Enter EN Name" value="{{ old('name', $item->name) }}" required />
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label" for="basic-default-name_bn">Name Bn</label>
                                <input type="text" class="form-control" id="basic-default-name_bn" name="name_bn" placeholder="Enter BN Name" value="{{ old('name_bn', $item->name_bn) }}" />
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label" for="unit">Unit <span class="text-danger">*</span></label>
                                <select id="unit" class="form-select js-example-basic-single" name="unit" required>
                                    <option value="">-- Select Unit --</option>
                                    @foreach($allUnits as $key => $itm)
                                        <option value="{{ $key }}" {{ (string)old('unit', $item->unit) === (string)$key ? 'selected' : '' }}>{{ $itm }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label" for="status">Status <span class="text-danger">*</span></label>
                                <select id="status" class="form-select" name="status" required>
                                    <option value="1" {{ (string)old('status', $item->status ?? 1) === '1' ? 'selected' : '' }}>Active</option>
                                    <option value="0" {{ (string)old('status', $item->status ?? 1) === '0' ? 'selected' : '' }}>Inactive</option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">Update Basic Info</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Variants Summary Card -->
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h6 class="mb-0">Item Variants ({{ $item->variants->count() }})</h6>
                    <a href="{{ route('stockitem-variants', $item->id) }}" class="btn btn-sm btn-primary">
                        <i class="bx bx-plus me-1"></i> Add / Edit Variants
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive text-nowrap">
                        <table class="table table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Category Hierarchy (Layers)</th>
                                    <th>Variant Label</th>
                                    <th>Barcode</th>
                                    <th class="text-end">Purchase Rate</th>
                                    <th class="text-end">Sales Rate</th>
                                    <th class="text-end">Stock Qty</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($item->variants as $vKey => $variant)
                                    <tr>
                                        <td>{{ $vKey + 1 }}</td>
                                        <td>
                                            <span class="badge bg-label-primary me-1">{{ $variant->layer_depth }}L</span>
                                            {{ $variant->category_path ?: '-' }}
                                        </td>
                                        <td>{{ $variant->variant_name ?: '-' }}</td>
                                        <td>{{ $variant->barcode ?: '-' }}</td>
                                        <td class="text-end">{{ number_format((float)$variant->purchase_rate, 2) }}</td>
                                        <td class="text-end">{{ number_format((float)$variant->sales_rate, 2) }}</td>
                                        <td class="text-end fw-bold">{{ number_format((float)$variant->stock_quantity, 2) }}</td>
                                        <td>
                                            @if($variant->status)
                                                <span class="badge bg-label-success">Active</span>
                                            @else
                                                <span class="badge bg-label-secondary">Inactive</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-3">
                                            No variants configured yet. <a href="{{ route('stockitem-variants', $item->id) }}">Click here to add variants.</a>
                                        </td>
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
@endsection
