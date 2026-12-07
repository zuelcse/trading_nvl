@extends('layouts/contentNavbarLayout')

@section('title', 'New Purchase')

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex items-center justify-content-between">
                    <span>{{ __('New Purchase') }}</span>
                    <a href="{{ url('/purchase/list') }}" class="btn btn-outline-secondary btn-sm float-left">
                        Go Back
                    </a>
                </div>
                
                <div class="card-body">
                    @include('alerts.alert')
                    <form method="POST" action="{{route('purchase.voucher.create')}}">
                        @csrf
                        <input type="hidden" name="voucherType" value="{{$voucherType}}"/>
                        <div class="mb-1 p-2 border border-secondary">
                            <div class="row g-2">
                                <div class="col-12 col-sm-3">
                                    <div class="row">
                                        <label class="col-sm-6 col-form-label">Voucher No.</label>
                                        <div class="col-sm-6">
                                            <span class="form-control form-control-sm bg-secondary-subtle">{{ $voucher_no }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12 col-sm-3">
                                   <div class="row">
                                        <label class="col-sm-4 col-form-label" for="date">Date</label>
                                        <div class="col-sm-8">
                                            <input type="date" autofocus class="form-control form-control-sm" name="date" id="date" value="{{ old('date', date('Y-m-d')) }}" required="required"/>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12 col-sm-6">
                                    <div class="row">
                                        <label class="col-8 col-sm-3 col-form-label" for="ledger">Ledger Name</label>
                                        <div class="col-12 col-sm-9">
                                            <select class="form-control form-control-sm js-example-basic-single" name="ledger" id="ledger" required="required">
                                                <option value="">Select Ledger Type</option>
                                                @foreach ($ledgers as $item)
                                                    <option value="{{ $item->id }}" {{ (string)old('ledger') === (string)$item->id ? 'selected' : '' }}>{{ $item->alias.'-'.$item->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-2 table-responsive">
                                <table class="table table-bordered border border-secondary" id="itemTable" style="min-width: 820px;">
                                    <thead>
                                        <tr class="text-center">
                                            <th width="25%">Item</th>
                                            <th width="28%">Variant (Category Layers)</th>
                                            <th width="12%">Qty</th>
                                            <th width="12%">Rate</th>
                                            <th width="13%">Total</th>
                                            <th width="10%">Action</th>
                                        </tr>
                                        <tr>
                                            <th class="m-0 p-1">
                                                <select class="form-control form-control-sm items js-example-basic-single" id="itemSelect">
                                                    <option value="">Select Item</option>
                                                    @forelse($stockItem as $sItem)
                                                        <option value="{{ $sItem->id }}" data-name="{{ $sItem->name }}" data-unit="{{ $sItem->unitDetail->name ?? '' }}">
                                                            {{ $sItem->name }}{{ $sItem->unitDetail ? ' ('.$sItem->unitDetail->name.')' : '' }}
                                                        </option>
                                                    @empty
                                                        <option value="">No Items Found</option>
                                                    @endforelse
                                                </select>
                                            </th>
                                            <th class="m-0 p-1">
                                                <select class="form-control form-control-sm js-example-basic-single" id="variantSelect">
                                                    <option value="">Select Variant</option>
                                                </select>
                                            </th>
                                            <th class="m-0 p-1">
                                                <input id="qtyInput" type="number" step="any" min="0.01" class="form-control form-control-sm"
                                                    placeholder="Qty" autocomplete="off" onkeyup="rateCal('qty')"/>
                                            </th>
                                            <th class="m-0 p-1">
                                                <input id="rateInput" type="number" step="any" min="0" class="form-control form-control-sm" placeholder="Rate" autocomplete="off" onkeyup="rateCal('rate')"/>
                                            </th>
                                            <th class="m-0 p-1">
                                                <input id="amount" type="number" step="any" min="0" class="form-control form-control-sm amount" placeholder="(Qty x Rate)" autocomplete="off" onkeyup="rateCal('amount')"/>
                                            </th>
                                            <th class="m-0 p-1 text-center">
                                                <button title="Add More!" onclick="addItemBtn(0)" type="button" class="btn btn-sm btn-secondary">+</button>
                                                <button title="Add & Next!" onclick="addItemBtn(1)" type="button" class="btn btn-sm btn-secondary">&gt;</button>
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>

                            <div class="mt-2">
                                <div class="row">
                                    <div class="col-12">
                                        <div class="row">
                                            <label class="col-6 col-sm-10 col-form-label text-end" for="payable_amount">Payable Amount TK</label>
                                            <div class="col-6 col-sm-2">
                                                <input type="text" class="form-control form-control-sm text-end" id="payable_amount" name="payable_amount" placeholder="Payable Amount" readonly autocomplete="off"/>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="row">
                                            <label class="col-6 col-sm-10 col-form-label text-end" for="paid_amount">Paid Amount TK</label>
                                            <div class="col-6 col-sm-2">
                                                <input type="text" onkeyup="getBalanceAmount()" class="form-control form-control-sm text-end" id="paid_amount" name="paid_amount" placeholder="Enter Paid Amount" autocomplete="off"/>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="row">
                                            <label class="col-6 col-sm-10 col-form-label text-end" for="balance">Balance/Refund TK</label>
                                            <div class="col-6 col-sm-2">
                                                <input type="text" class="form-control form-control-sm text-end" id="balance" name="balance" placeholder="Balance" autocomplete="off"/>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 mb-2">
                                        <div class="row">
                                            <label class="col-8 col-sm-4 col-form-label" for="narration_remarks">Narration/Remarks</label>
                                            <div class="col-12 col-sm-8">
                                                <textarea name="narration_remarks" id="narration_remarks" rows="1" class="form-control form-control-sm"></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-sm-12">
                                <button type="submit" class="btn btn-primary active d-table m-0 m-auto" onclick="return confirm('Are you want to proceed?')">Create</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        const ITEM_VARIANTS_MAP = @json($variantsMap);

        $(document).ready(function () {
            $('.js-example-basic-single').select2({ width: '100%' });

            $('#itemSelect').on('change', function () {
                const itemId = $(this).val();
                const $variant = $('#variantSelect');
                $variant.empty().append('<option value="">Select Variant</option>');
                $('#rateInput').val('');
                $('#amount').val('');

                const list = ITEM_VARIANTS_MAP[itemId] || [];
                list.forEach(function (v) {
                    $variant.append(new Option(`${v.label}${v.barcode ? ' [' + v.barcode + ']' : ''} (Stock: ${v.stock_quantity})`, v.id));
                });

                if (list.length === 1) {
                    $variant.val(String(list[0].id)).trigger('change');
                } else {
                    $variant.trigger('change');
                }
            });

            $('#variantSelect').on('change', function () {
                const itemId = $('#itemSelect').val();
                const variantId = $(this).val();
                const list = ITEM_VARIANTS_MAP[itemId] || [];
                const found = list.find(v => String(v.id) === String(variantId));

                if (found) {
                    const rate = found.purchase_rate > 0 ? found.purchase_rate : found.sales_rate;
                    $('#rateInput').val(rate);
                    if (!$('#qtyInput').val()) {
                        $('#qtyInput').val(1);
                    }
                    rateCal('rate');
                }
            });
        });

        let m = 1;
        function addItemBtn(nextMode) {
            let itemId = $('#itemSelect').val();
            let variantId = $('#variantSelect').val();
            let itemName = $('#itemSelect option:selected').data('name') || $('#itemSelect option:selected').text();
            let list = ITEM_VARIANTS_MAP[itemId] || [];
            let variantObj = list.find(v => String(v.id) === String(variantId));
            let variantLabel = variantObj ? variantObj.label : $('#variantSelect option:selected').text();

            let qty = parseFloat($('#qtyInput').val()) || 0;
            let rate = parseFloat($('#rateInput').val()) || 0;

            if (!itemId) {
                alert('Select an item');
                return;
            }
            if (!variantId) {
                alert('Select a variant');
                return;
            }
            if (qty <= 0) {
                alert('Enter a valid quantity');
                return;
            }

            let total = qty * rate;

            let row = `
                <tr>
                    <td>${itemName} <input type="hidden" name="item[${m}][name]" value="${itemId}"></td>
                    <td>${variantLabel} <input type="hidden" name="item[${m}][variant_id]" value="${variantId}"></td>
                    <td>${qty} <input name="item[${m}][quantity]" class="form-control tableQty" type="hidden" value="${qty}"></td>
                    <td>${rate.toFixed(2)} <input name="item[${m}][rate]" class="form-control tableRate" type="hidden" value="${rate}" readonly></td>
                    <td>${total.toFixed(2)} <input name="item[${m}][total]" class="form-control tableTotal" type="hidden" value="${total.toFixed(2)}" readonly></td>
                    <td class="text-center"><button type="button" class="btn btn-danger btn-sm removeBtn">X</button></td>
                </tr>`;

            document.querySelector('#itemTable tbody').insertAdjacentHTML('beforeend', row);
            updateGrandTotal();

            $('#itemSelect').val(null).trigger('change');
            $('#variantSelect').empty().append('<option value="">Select Variant</option>').trigger('change');
            $('#qtyInput').val('');
            $('#rateInput').val('');
            $('#amount').val('');

            if (nextMode === 1) {
                $('#paid_amount').focus();
            } else {
                $('#itemSelect').select2('open');
            }

            m++;
        }

        document.addEventListener('click', function (e) {
            if (e.target.classList.contains('removeBtn')) {
                e.target.closest('tr').remove();
                updateGrandTotal();
            }
        });

        function rateCal(itype) {
            let qty = parseFloat($('#qtyInput').val()) || 0;
            let rate = parseFloat($('#rateInput').val()) || 0;
            let amount = parseFloat($('#amount').val()) || 0;

            if (itype === 'qty' || itype === 'rate') {
                $('#amount').val((qty * rate).toFixed(2));
            } else if (itype === 'amount' && qty > 0) {
                $('#rateInput').val((amount / qty).toFixed(2));
            }
        }

        function getBalanceAmount() {
            let payable_amount = parseFloat($('#payable_amount').val()) || 0;
            let paid_amount = parseFloat($('#paid_amount').val()) || 0;
            $('#balance').val((paid_amount - payable_amount).toFixed(2));
        }

        function updateGrandTotal() {
            let sum = 0;
            document.querySelectorAll('.tableTotal').forEach(t => sum += parseFloat(t.value) || 0);
            document.getElementById('payable_amount').value = sum.toFixed(2);
            getBalanceAmount();
        }
    </script>

@endsection
