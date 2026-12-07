@extends('layouts/contentNavbarLayout')

@section('title', 'Items')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex flex-wrap items-center justify-content-between gap-2">
                    <div>
                        <h5 class="mb-0">{{ __('Items (Basic Information & Variants)') }}</h5>
                        <small class="text-muted">Manage Item basic details (Name, Name Bn, Unit, Status) and multi-level Variants under Categories.</small>
                    </div>
                    <a href="{{ url('/stockitem/create') }}" class="btn btn-primary">
                        <i class="bx bx-plus me-1"></i> New Item
                    </a>
                </div>

                <div class="card-body">
                    @include('alerts.alert')

                    <form method="GET" action="{{ route('setting-item') }}" class="row g-2 mb-3">
                        <div class="col-md-4">
                            <input type="text" name="search" class="form-control" placeholder="Search item name / Bangla name..." value="{{ $search ?? '' }}">
                        </div>
                        <div class="col-md-3">
                            <select name="status" class="form-select">
                                <option value="">-- All Status --</option>
                                <option value="1" {{ (string)($statusFilter ?? '') === '1' ? 'selected' : '' }}>Active</option>
                                <option value="0" {{ (string)($statusFilter ?? '') === '0' ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-outline-primary">Filter</button>
                            @if(!empty($search) || ($statusFilter !== null && $statusFilter !== ''))
                                <a href="{{ route('setting-item') }}" class="btn btn-outline-secondary">Reset</a>
                            @endif
                        </div>
                    </form>

                    <div class="table-responsive text-nowrap">
                        <table class="table table-bordered table-hover align-middle">
                            <thead>
                                <tr>
                                    <th style="width: 60px;">#</th>
                                    <th>Name</th>
                                    <th>Name Bn</th>
                                    <th style="width: 100px;">Unit</th>
                                    <th style="width: 100px;">Status</th>
                                    <th style="width: 110px;">Variants</th>
                                    <th class="text-end" style="width: 130px;">Total Stock</th>
                                    <th style="width: 220px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="table-border-bottom-0">
                                @forelse($stockItem as $key => $item)
                                    <tr>
                                        <td>{{ $stockItem->firstItem() + $key }}</td>
                                        <td><strong>{{ $item->name }}</strong></td>
                                        <td>{{ $item->name_bn ?: '-' }}</td>
                                        <td>{{ $item->unitDetail->name ?? ($allUnits[$item->unit] ?? '-') }}</td>
                                        <td>
                                            @if((int)($item->status ?? 1) === 1)
                                                <span class="badge bg-label-success">Active</span>
                                            @else
                                                <span class="badge bg-label-secondary">Inactive</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <a href="{{ route('stockitem-variants', $item->id) }}" class="badge bg-label-info">
                                                {{ $item->variants_count ?? 0 }} {{ ($item->variants_count ?? 0) === 1 ? 'Variant' : 'Variants' }}
                                            </a>
                                        </td>
                                        <td class="text-end fw-bold">
                                            {{ number_format((float)($item->total_variant_stock ?? $item->quantity ?? 0), 2) }}
                                        </td>
                                        <td>
                                            <a class="btn btn-sm btn-info" href="{{ route('stockitem-variants', $item->id) }}">
                                                <i class="bx bx-layer me-1"></i> Variants
                                            </a>
                                            <a class="btn btn-sm btn-success" href="{{ url('setting/item-update/'.$item->id) }}">
                                                Edit
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">No Item Found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $stockItem->withQueryString()->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
