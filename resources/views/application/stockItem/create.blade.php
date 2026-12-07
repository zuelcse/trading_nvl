@extends('layouts/contentNavbarLayout')

@section('title', 'New Item')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <div>
                        <h5 class="mb-0">{{ __('Create Item (Basic Information)') }}</h5>
                        <small class="text-muted">Rate, category hierarchy (2-5 layers), and stock quantity are managed under Item Variants.</small>
                    </div>
                    <a href="{{ route('setting-item') }}" class="btn btn-outline-secondary btn-sm">Back to Items</a>
                </div>
                <div class="card-body">
                    @include('alerts.alert')
                    <form method="POST" action="{{ url('/stockitem/create-action') }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-12 col-sm-6">
                                <label class="form-label" for="basic-default-name">Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="basic-default-name" name="name" placeholder="Enter EN Name" value="{{ old('name') }}" required />
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label" for="basic-default-name_bn">Name Bn</label>
                                <input type="text" class="form-control" id="basic-default-name_bn" name="name_bn" placeholder="Enter BN Name" value="{{ old('name_bn') }}" />
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label" for="unit">Unit <span class="text-danger">*</span></label>
                                <select id="unit" class="form-select js-example-basic-single" name="unit" required>
                                    <option value="">-- Select Unit --</option>
                                    @foreach($allUnits as $key => $item)
                                        <option value="{{ $key }}" {{ (string)old('unit') === (string)$key ? 'selected' : '' }}>{{ $item }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label" for="status">Status <span class="text-danger">*</span></label>
                                <select id="status" class="form-select" name="status" required>
                                    <option value="1" {{ (string)old('status', '1') === '1' ? 'selected' : '' }}>Active</option>
                                    <option value="0" {{ (string)old('status') === '0' ? 'selected' : '' }}>Inactive</option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-4 d-flex gap-2">
                            <button type="submit" name="action" value="save_and_variants" class="btn btn-primary">
                                <i class="bx bx-layer me-1"></i> Save &amp; Add Variants
                            </button>
                            <button type="submit" name="action" value="save" class="btn btn-outline-primary">
                                Save Item Only
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
