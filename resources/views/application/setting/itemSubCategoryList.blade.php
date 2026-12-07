@extends('layouts/contentNavbarLayout')

@section('title', 'Category Variant Layers (Sub Categories)')

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h5 class="mb-0">{{ __('Category Variant Layers (Layers 2 to 5)') }}</h5>
                        <small class="text-muted">Manage hierarchical layers under Root Categories (Layer 1: Category &rarr; Layer 2 &rarr; Layer 3 &rarr; Layer 4 &rarr; Layer 5).</small>
                    </div>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                        <i class="bx bx-plus me-1"></i> New Layer Node
                    </button>
                </div>

                <div class="card-body">
                    @include('alerts.alert')

                    <form method="GET" action="{{ route('setting-item-sub-category') }}" class="row g-2 mb-3">
                        <div class="col-md-3">
                            <select name="category_id" class="form-select">
                                <option value="">-- All Categories (Layer 1) --</option>
                                @foreach($categories as $catId => $catName)
                                    <option value="{{ $catId }}" {{ (string)($categoryId ?? '') === (string)$catId ? 'selected' : '' }}>
                                        {{ $catName }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="level" class="form-select">
                                <option value="">-- All Layers --</option>
                                @foreach([2, 3, 4, 5] as $lvl)
                                    <option value="{{ $lvl }}" {{ (string)($levelFilter ?? '') === (string)$lvl ? 'selected' : '' }}>
                                        Layer {{ $lvl }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <input type="text" name="search" class="form-control" placeholder="Search layer name or path..." value="{{ $search ?? '' }}">
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-outline-primary">Filter</button>
                            @if(!empty($categoryId) || !empty($levelFilter) || !empty($search))
                                <a href="{{ route('setting-item-sub-category') }}" class="btn btn-outline-secondary">Reset</a>
                            @endif
                        </div>
                    </form>

                    <div class="table-responsive text-nowrap">
                        <table class="table table-bordered table-hover align-middle">
                            <thead>
                                <tr>
                                    <th style="width: 60px;">SL</th>
                                    <th>Root Category (L1)</th>
                                    <th>Layer Node Name</th>
                                    <th>Full Hierarchy Path</th>
                                    <th style="width: 95px;">Layer</th>
                                    <th style="width: 100px;">Status</th>
                                    <th style="width: 100px;">Variants</th>
                                    <th style="width: 220px;">Action</th>
                                </tr>
                            </thead>
                            <tbody class="table-border-bottom-0">
                                @forelse($subCategories as $key => $item)
                                    @php
                                        $indent = max(0, ((int) $item->level - 2) * 18);
                                        $layerColors = [
                                            2 => 'bg-label-primary',
                                            3 => 'bg-label-info',
                                            4 => 'bg-label-warning',
                                            5 => 'bg-label-dark',
                                        ];
                                    @endphp
                                    <tr>
                                        <td>{{ $subCategories->firstItem() + $key }}</td>
                                        <td>{{ $item->category->name ?? '-' }}</td>
                                        <td>
                                            <span style="padding-left: {{ $indent }}px; display: inline-block;">
                                                @if((int)$item->level > 2)
                                                    <span class="text-muted me-1">&lfloor;&mdash;</span>
                                                @endif
                                                <strong>{{ $item->name }}</strong>
                                            </span>
                                        </td>
                                        <td class="text-wrap small text-muted">{{ $item->hierarchy_path }}</td>
                                        <td class="text-center">
                                            <span class="badge {{ $layerColors[$item->level] ?? 'bg-label-secondary' }}">
                                                Layer {{ $item->level }}
                                            </span>
                                        </td>
                                        <td>
                                            @if($item->is_active)
                                                <span class="badge bg-label-success">Active</span>
                                            @else
                                                <span class="badge bg-label-secondary">Inactive</span>
                                            @endif
                                        </td>
                                        <td class="text-center">{{ $item->variants_count ?? 0 }}</td>
                                        <td>
                                            @if((int) $item->level < 5)
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-info addChildBtn"
                                                        data-category-id="{{ $item->category_id }}"
                                                        data-node-id="{{ $item->id }}"
                                                        data-level="{{ $item->level }}"
                                                        data-l2="{{ $item->level == 2 ? $item->id : ($item->level == 3 ? $item->parent_id : ($item->level == 4 ? optional($item->parent)->parent_id : '')) }}"
                                                        data-l3="{{ $item->level == 3 ? $item->id : ($item->level == 4 ? $item->parent_id : '') }}"
                                                        data-l4="{{ $item->level == 4 ? $item->id : '' }}"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#addModal"
                                                        title="Add Layer {{ (int)$item->level + 1 }} Child">
                                                    +L{{ (int)$item->level + 1 }}
                                                </button>
                                            @endif
                                            <button type="button"
                                                    class="btn btn-sm btn-primary editBtn"
                                                    data-id="{{ $item->id }}"
                                                    data-category-id="{{ $item->category_id }}"
                                                    data-parent-id="{{ $item->parent_id }}"
                                                    data-level="{{ $item->level }}"
                                                    data-name="{{ $item->name }}"
                                                    data-is-active="{{ $item->is_active }}"
                                                    data-l2="{{ $item->level == 3 ? $item->parent_id : ($item->level == 4 ? optional($item->parent)->parent_id : ($item->level == 5 ? optional(optional($item->parent)->parent)->parent_id : '')) }}"
                                                    data-l3="{{ $item->level == 4 ? $item->parent_id : ($item->level == 5 ? optional($item->parent)->parent_id : '') }}"
                                                    data-l4="{{ $item->level == 5 ? $item->parent_id : '' }}"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editModal">
                                                Edit
                                            </button>
                                            <form action="{{ route('setting-item-sub-category-delete', $item->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this category layer?');">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">No Category Layer found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $subCategories->withQueryString()->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Modal -->
    <div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Category Layer Node</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="addForm">
                    @csrf
                    <input type="hidden" name="parent_id" id="add_parent_id" value="">
                    <div class="modal-body">
                        <div id="addFormErrors" class="alert alert-danger d-none"></div>
                        <div class="alert alert-info py-2 small mb-3" id="addLayerPreview">
                            Target Level: <strong>Layer 2</strong> (directly under Category)
                        </div>
                        <div class="mb-3">
                            <label for="add_category_id" class="form-label">Category (Layer 1) <span class="text-danger">*</span></label>
                            <select name="category_id" id="add_category_id" class="form-select" required>
                                <option value="">-- Select Category (Layer 1) --</option>
                                @foreach($categories as $catId => $catName)
                                    <option value="{{ $catId }}" {{ (string)($categoryId ?? '') === (string)$catId ? 'selected' : '' }}>
                                        {{ $catName }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="add_parent_l2" class="form-label">Parent Layer 2 (Optional — leave blank to create Layer 2)</label>
                            <select id="add_parent_l2" class="form-select">
                                <option value="">-- None (Create at Layer 2) --</option>
                            </select>
                        </div>
                        <div class="mb-3 d-none" id="add_l3_wrap">
                            <label for="add_parent_l3" class="form-label">Parent Layer 3 (Optional — leave blank to create Layer 3)</label>
                            <select id="add_parent_l3" class="form-select">
                                <option value="">-- None (Create at Layer 3) --</option>
                            </select>
                        </div>
                        <div class="mb-3 d-none" id="add_l4_wrap">
                            <label for="add_parent_l4" class="form-label">Parent Layer 4 (Optional — leave blank to create Layer 4)</label>
                            <select id="add_parent_l4" class="form-select">
                                <option value="">-- None (Create at Layer 4) --</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="add_name" class="form-label">Node Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="add_name" class="form-control" placeholder="Enter Layer Name" required>
                        </div>
                        <div class="mb-3">
                            <label for="add_is_active" class="form-label">Status</label>
                            <select name="is_active" id="add_is_active" class="form-select">
                                <option value="1" selected>Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Category Layer Node</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editForm">
                    @csrf
                    <input type="hidden" name="id" id="edit_id">
                    <input type="hidden" name="parent_id" id="edit_parent_id" value="">
                    <div class="modal-body">
                        <div id="editFormErrors" class="alert alert-danger d-none"></div>
                        <div class="alert alert-info py-2 small mb-3" id="editLayerPreview">
                            Target Level: <strong>Layer 2</strong>
                        </div>
                        <div class="mb-3">
                            <label for="edit_category_id" class="form-label">Category (Layer 1) <span class="text-danger">*</span></label>
                            <select name="category_id" id="edit_category_id" class="form-select" required>
                                <option value="">-- Select Category (Layer 1) --</option>
                                @foreach($categories as $catId => $catName)
                                    <option value="{{ $catId }}">{{ $catName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit_parent_l2" class="form-label">Parent Layer 2 (Optional)</label>
                            <select id="edit_parent_l2" class="form-select">
                                <option value="">-- None (Layer 2) --</option>
                            </select>
                        </div>
                        <div class="mb-3 d-none" id="edit_l3_wrap">
                            <label for="edit_parent_l3" class="form-label">Parent Layer 3 (Optional)</label>
                            <select id="edit_parent_l3" class="form-select">
                                <option value="">-- None (Layer 3) --</option>
                            </select>
                        </div>
                        <div class="mb-3 d-none" id="edit_l4_wrap">
                            <label for="edit_parent_l4" class="form-label">Parent Layer 4 (Optional)</label>
                            <select id="edit_parent_l4" class="form-select">
                                <option value="">-- None (Layer 4) --</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit_name" class="form-label">Node Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="edit_name" class="form-control" placeholder="Enter Layer Name" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_is_active" class="form-label">Status</label>
                            <select name="is_active" id="edit_is_active" class="form-select">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('page-script')
<script>
    function renderValidationErrors(containerSelector, xhr) {
        const $container = $(containerSelector);
        $container.empty().addClass('d-none');

        if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
            let html = '<ul class="mb-0">';
            $.each(xhr.responseJSON.errors, function (key, messages) {
                html += '<li>' + messages[0] + '</li>';
                toastr.error(messages[0]);
            });
            html += '</ul>';
            $container.html(html).removeClass('d-none');
        } else {
            toastr.error('Something went wrong.');
        }
    }

    function setupLayerSelector(prefix) {
        const $cat = $('#' + prefix + '_category_id');
        const $l2 = $('#' + prefix + '_parent_l2');
        const $l3 = $('#' + prefix + '_parent_l3');
        const $l4 = $('#' + prefix + '_parent_l4');
        const $l3Wrap = $('#' + prefix + '_l3_wrap');
        const $l4Wrap = $('#' + prefix + '_l4_wrap');
        const $parentHidden = $('#' + prefix + '_parent_id');
        const $preview = $('#' + prefix + 'LayerPreview');

        function updateResolvedParent() {
            let parentId = '';
            let level = 2;
            if ($l4.val()) {
                parentId = $l4.val();
                level = 5;
            } else if ($l3.val()) {
                parentId = $l3.val();
                level = 4;
            } else if ($l2.val()) {
                parentId = $l2.val();
                level = 3;
            }
            $parentHidden.val(parentId);
            $preview.html('Target Level: <strong>Layer ' + level + '</strong>');
        }

        function fetchChildren(categoryId, parentId, $target, defaultLabel, excludeId = null) {
            $target.empty().append('<option value="">' + defaultLabel + '</option>');
            if (!categoryId) {
                return $.Deferred().resolve([]).promise();
            }
            const url = "{{ url('/sub-categories') }}/" + categoryId + "?include_inactive=1" + (parentId ? "&parent_id=" + parentId : "");
            return $.getJSON(url, function (rows) {
                $.each(rows, function (_, row) {
                    if (excludeId && String(row.id) === String(excludeId)) {
                        return;
                    }
                    $target.append(new Option(row.name, row.id));
                });
            });
        }

        function loadCascade(categoryId, preselect = {}, excludeId = null) {
            $l3Wrap.addClass('d-none');
            $l4Wrap.addClass('d-none');
            $l3.empty().append('<option value="">-- None (Layer 3) --</option>');
            $l4.empty().append('<option value="">-- None (Layer 4) --</option>');

            fetchChildren(categoryId, null, $l2, '-- None (Layer 2) --', excludeId).then(function () {
                if (preselect.l2) {
                    $l2.val(String(preselect.l2));
                    $l3Wrap.removeClass('d-none');
                    fetchChildren(categoryId, preselect.l2, $l3, '-- None (Layer 3) --', excludeId).then(function () {
                        if (preselect.l3) {
                            $l3.val(String(preselect.l3));
                            $l4Wrap.removeClass('d-none');
                            fetchChildren(categoryId, preselect.l3, $l4, '-- None (Layer 4) --', excludeId).then(function () {
                                if (preselect.l4) {
                                    $l4.val(String(preselect.l4));
                                }
                                updateResolvedParent();
                            });
                        } else {
                            updateResolvedParent();
                        }
                    });
                } else {
                    updateResolvedParent();
                }
            });
        }

        $cat.on('change', function () {
            const excludeId = prefix === 'edit' ? $('#edit_id').val() : null;
            loadCascade($(this).val(), {}, excludeId);
        });

        $l2.on('change', function () {
            const val = $(this).val();
            const catId = $cat.val();
            const excludeId = prefix === 'edit' ? $('#edit_id').val() : null;
            $l4Wrap.addClass('d-none');
            $l4.val('');
            if (val) {
                $l3Wrap.removeClass('d-none');
                fetchChildren(catId, val, $l3, '-- None (Layer 3) --', excludeId).then(updateResolvedParent);
            } else {
                $l3Wrap.addClass('d-none');
                $l3.val('');
                updateResolvedParent();
            }
        });

        $l3.on('change', function () {
            const val = $(this).val();
            const catId = $cat.val();
            const excludeId = prefix === 'edit' ? $('#edit_id').val() : null;
            if (val) {
                $l4Wrap.removeClass('d-none');
                fetchChildren(catId, val, $l4, '-- None (Layer 4) --', excludeId).then(updateResolvedParent);
            } else {
                $l4Wrap.addClass('d-none');
                $l4.val('');
                updateResolvedParent();
            }
        });

        $l4.on('change', updateResolvedParent);

        return { loadCascade, updateResolvedParent };
    }

    const addCascade = setupLayerSelector('add');
    const editCascade = setupLayerSelector('edit');

    let pendingAddPrefill = null;

    $(document).on('click', '.addChildBtn', function () {
        pendingAddPrefill = {
            categoryId: $(this).data('category-id'),
            l2: $(this).data('l2') || '',
            l3: $(this).data('l3') || '',
            l4: $(this).data('l4') || ''
        };
    });

    $('#addModal').on('show.bs.modal', function () {
        $('#add_name').val('');
        $('#add_is_active').val('1');
        $('#addFormErrors').empty().addClass('d-none');

        if (pendingAddPrefill) {
            $('#add_category_id').val(String(pendingAddPrefill.categoryId));
            addCascade.loadCascade(pendingAddPrefill.categoryId, {
                l2: pendingAddPrefill.l2,
                l3: pendingAddPrefill.l3,
                l4: pendingAddPrefill.l4
            });
            pendingAddPrefill = null;
        } else {
            addCascade.loadCascade($('#add_category_id').val(), {});
        }
    });

    $('#addForm').on('submit', function (e) {
        e.preventDefault();
        $.ajax({
            url: "{{ route('setting-item-sub-category-create') }}",
            method: "POST",
            data: $(this).serialize(),
            success: function () {
                $('#addModal').modal('hide');
                location.reload();
            },
            error: function (xhr) {
                renderValidationErrors('#addFormErrors', xhr);
            }
        });
    });

    $(document).on('click', '.editBtn', function () {
        $('#editFormErrors').empty().addClass('d-none');
        const id = $(this).data('id');
        const catId = $(this).data('category-id');
        $('#edit_id').val(id);
        $('#edit_category_id').val(String(catId));
        $('#edit_name').val($(this).data('name'));
        $('#edit_is_active').val($(this).data('is-active'));

        editCascade.loadCascade(catId, {
            l2: $(this).data('l2') || '',
            l3: $(this).data('l3') || '',
            l4: $(this).data('l4') || ''
        }, id);
    });

    $('#editForm').on('submit', function (e) {
        e.preventDefault();
        $.ajax({
            url: "{{ route('setting-item-sub-category-update') }}",
            method: "POST",
            data: $(this).serialize(),
            success: function () {
                $('#editModal').modal('hide');
                location.reload();
            },
            error: function (xhr) {
                renderValidationErrors('#editFormErrors', xhr);
            }
        });
    });
</script>
@endsection
