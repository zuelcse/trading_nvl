@extends('layouts/contentNavbarLayout')

@section('title', 'New Sales Invoice')

@section('content')

    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex items-center justify-content-between">
                    <span>{{ __('New Sales Invoice') }}</span>
                    <a href="{{ url('/sales/list') }}" class="btn btn-outline-secondary btn-sm float-left">
                        Go Back
                    </a>
                </div>
                
                <div class="card-body">
                    @include('alerts.alert')
                    <form method="POST" action="{{route('sales.voucher.create')}}">
                        @csrf
                        <input type="hidden" name="voucherType" value="{{$voucherType}}"/>
                        <div class="mb-4 p-4 border border-secondary">
                            <div class="row">
                                <div class="col-12 col-sm-6 mb-2">
                                    <div class="row">
                                        <label class="col-sm-4 col-form-label">Voucher No.</label>
                                        <div class="col-sm-8">
                                            <span class="form-control form-control-sm bg-secondary-subtle">{{ $voucher_no }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12 col-sm-6 mb-2">
                                   <div class="row">
                                        <label class="col-sm-4 col-form-label" for="basic-default-date">Date</label>
                                        <div class="col-sm-8">
                                            <input type="date" autofocus class="form-control form-control-sm" id="basic-default-date"
                                                name="date" value="{{ old('date', date('Y-m-d')) }}" required="required"/>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12 col-sm-6 mb-2">
                                    <div class="row">
                                        <label class="col-8 col-sm-4 col-form-label" for="basic-default-ledger">Ledger Name</label>
                                        <div class="col-12 col-sm-8">
                                            <select class="form-control form-control-sm js-example-basic-single"
                                                id="basic-default-ledger" name="ledger" required="required">
                                                <option value="">Select Ledger Type</option>
                                                @foreach ($ledgers as $item)
                                                    <option value="{{ $item->id }}" {{ (string)old('ledger') === (string)$item->id ? 'selected' : '' }}>{{ $item->alias.'-'.$item->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <div class="mb-4">
                            <div class="mt-2 mb-2 fieldHeader">
                                <div class="row py-2">
                                    <span>Items &amp; Variants</span>
                                </div>
                            </div>

                            <div class="mt-2 mb-2 pb-2 border border-secondary">
                                <div class="row px-4 pt-3">
                                    <div class="col-12 col-sm-6 mb-2">
                                        <div class="row">
                                            <label class="col-4 col-sm-3 col-form-label" for="items0">Item</label>
                                            <div class="col-8 col-sm-9">
                                                <select onchange="onItemChange(0)" class="form-control form-control-sm items js-example-basic-single" id="items0"
                                                    name="item[0][name]" required="required">
                                                    <option value="">Select Item</option>
                                                    @forelse($stockItem as $item)
                                                        <option value="{{ $item->id }}">{{ $item->name }}{{ $item->unitDetail ? ' ('.$item->unitDetail->name.')' : '' }}</option>
                                                    @empty
                                                        <option value="">No Items Found</option>
                                                    @endforelse
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-6 mb-2">
                                        <div class="row">
                                            <label class="col-4 col-sm-3 col-form-label" for="variant0">Variant</label>
                                            <div class="col-8 col-sm-9">
                                                <select onchange="onVariantChange(0)" class="form-control form-control-sm js-example-basic-single" id="variant0"
                                                    name="item[0][variant_id]" required="required">
                                                    <option value="">Select Variant</option>
                                                </select>
                                                <small class="text-muted" id="variantInfo0"></small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row px-4">
                                    <div class="col-12 col-sm-4 mb-2">
                                        <div class="row">
                                            <label class="col-5 col-form-label" for="rate0">Rate</label>
                                            <div class="col-7">
                                                <input id="rate0" onkeyup="getAmount(0)" type="number" step="any" min="0" class="form-control form-control-sm" name="item[0][rate]" placeholder="Enter Rate" required autocomplete="off"/>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-4 mb-2">
                                        <div class="row">
                                            <label class="col-5 col-form-label" for="quantity0">Quantity</label>
                                            <div class="col-7">
                                                <input id="quantity0" onkeyup="getAmount(0)" type="number" step="any" min="0.01" class="form-control form-control-sm"
                                                    name="item[0][quantity]" placeholder="Enter Quantity" required="required" autocomplete="off" />
                                            </div>
                                        </div>    
                                    </div>
                                    <div class="col-12 col-sm-4 mb-2"> 
                                        <div class="row">   
                                            <label class="col-5 col-form-label" for="amount0">AMOUNT</label>
                                            <div class="col-7">
                                                <input id="amount0" onkeyup="getRate(0)" type="number" step="any" min="0" class="form-control form-control-sm"
                                                    name="item[0][amount]" placeholder="(Qty x Rate)" required="required" autocomplete="off"/>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-4 mb-2">
                                        <div class="row">
                                            <label class="col-5 col-form-label" for="basic-default-discount0">Discount(%)</label>
                                            <div class="col-7">
                                                <input onkeyup="discount(0)" type="number" step="any" min="0" value="0" class="form-control form-control-sm"
                                                    id="basic-default-discount0" name="item[0][discount]" placeholder="Enter Discount %" autocomplete="off"/>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-4 mb-2">
                                        <div class="row">
                                            <label class="col-5 col-form-label" for="basic-default-damount0">DISCOUNT (TK)</label>
                                            <div class="col-7">
                                                <input type="number" name="item[0][damount]" value="0" class="form-control form-control-sm"
                                                    step="any" id="basic-default-damount0" readonly="readonly" />
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-4 mb-2">
                                        <div class="row">
                                            <label class="col-5 col-form-label" for="basic-default-amountwithtax0">Total Amount</label>
                                            <div class="col-7">
                                                <input type="number" class="form-control form-control-sm total" readonly="readonly"
                                                    id="basic-default-amountwithtax0" name="item[0][amountwithtax]"
                                                    step="any" required="required"/>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div id="dynamic_field"></div>

                            <div class="row">
                                <div class="col-12 col-sm-6 mt-2">
                                    <button id="newItemOnEnter" type="button" class="btn btn-sm btn-secondary mb-1">Add New Item</button>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <div class="mb-5">
                            <div class="mt-2 mb-2 border border-secondary p-4">
                                <div class="row">
                                    <div class="col-12">
                                        <div class="row">
                                            <label class="col-6 col-sm-10 col-form-label text-end" for="extra_discount">Extra Discount TK</label>
                                            <div class="col-6 col-sm-2">
                                                <input type="number" step="any" min="0" onkeyup="discount(0)" class="form-control form-control-sm text-end" id="extra_discount" name="extra_discount" placeholder="Extra Discount TK" autocomplete="off"/>
                                            </div>
                                        </div>
                                    </div>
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
                                                <input type="number" step="any" min="0" onkeyup="getBalanceAmount()" class="form-control form-control-sm text-end" id="paid_amount" name="paid_amount" placeholder="Enter Paid Amount" autocomplete="off"/>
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
                                            <label class="col-8 col-sm-3 col-form-label" for="narration_remarks">Narration/Remarks</label>
                                            <div class="col-12 col-sm-9">
                                                <textarea name="narration_remarks" id="narration_remarks" class="form-control form-control-sm"></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <hr>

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

        function onItemChange(idx) {
            const itemId = $(`#items${idx}`).val();
            const $variant = $(`#variant${idx}`);
            $variant.empty().append('<option value="">Select Variant</option>');
            $(`#variantInfo${idx}`).text('');
            $(`#rate${idx}`).val('');
            $(`#amount${idx}`).val('');

            const list = ITEM_VARIANTS_MAP[itemId] || [];
            list.forEach(function (v) {
                $variant.append(new Option(`${v.label}${v.barcode ? ' [' + v.barcode + ']' : ''} (Stock: ${v.stock_quantity})`, v.id));
            });

            if (list.length === 1) {
                $variant.val(String(list[0].id)).trigger('change');
                onVariantChange(idx);
            } else {
                $variant.trigger('change');
            }
        }

        function onVariantChange(idx) {
            const itemId = $(`#items${idx}`).val();
            const variantId = $(`#variant${idx}`).val();
            const list = ITEM_VARIANTS_MAP[itemId] || [];
            const found = list.find(v => String(v.id) === String(variantId));

            if (found) {
                $(`#rate${idx}`).val(found.sales_rate);
                $(`#variantInfo${idx}`).text(`Unit: ${found.unit_name || '-'} | Stock: ${found.stock_quantity}`);
                if (!$(`#quantity${idx}`).val()) {
                    $(`#quantity${idx}`).val(1);
                }
                getAmount(idx);
            } else {
                $(`#variantInfo${idx}`).text('');
            }
        }

        function getAmount(idx) {
            var rate = parseFloat($(`#rate${idx}`).val()) || 0;
            var qty = parseFloat($(`#quantity${idx}`).val()) || 0;
            $(`#amount${idx}`).val((rate * qty).toFixed(2));
            discount(idx);
        }

        function getRate(idx) {
            var amount = parseFloat($(`#amount${idx}`).val()) || 0;
            var qty = parseFloat($(`#quantity${idx}`).val()) || 1;
            if (qty <= 0) qty = 1;
            $(`#rate${idx}`).val((amount / qty).toFixed(2));
            discount(idx);
        }

        function getBalanceAmount() {
            var payable_amount = parseFloat($(`#payable_amount`).val()) || 0;
            var paid_amount = parseFloat($(`#paid_amount`).val()) || 0;
            $(`#balance`).val((paid_amount - payable_amount).toFixed(2));
        }

        function discount(idx) {
            var discPct = parseFloat($(`#basic-default-discount${idx}`).val()) || 0;
            var amount = parseFloat($(`#amount${idx}`).val()) || 0;
            var discountAmount = (discPct / 100) * amount;
            var totalAmount = amount - discountAmount;
            $(`#basic-default-damount${idx}`).val(discountAmount.toFixed(2));
            $(`#basic-default-amountwithtax${idx}`).val(totalAmount.toFixed(2));

            var total = 0;
            $(".total").each(function () {
                total += parseFloat($(this).val()) || 0;
            });

            var extra_discount = parseFloat($(`#extra_discount`).val()) || 0;
            var payable_amount = total - extra_discount;
            $(`#payable_amount`).val(payable_amount.toFixed(2));
            getBalanceAmount();
        }
    
        let i = 1;
        function newItemOnSalesOrder() {
            let salesNewItemForm =
                `<div id="key${i}" class="mt-3 pb-2 border border-secondary">
                    <div class="row px-4 pt-2">
                        <div class="col-12 d-flex justify-content-end">
                            <button type="button" onclick="removeItemOnSalesOrder(${i})" class="btn btn-danger btn-sm">X</button>
                        </div>
                        <div class="col-12 col-sm-6 mb-2">
                            <div class="row">
                                <label class="col-4 col-sm-3 col-form-label" for="items${i}">Item</label>
                                <div class="col-8 col-sm-9">
                                    <select onchange="onItemChange(${i})" class="form-control form-control-sm items js-example-basic-single" id="items${i}"
                                        name="item[${i}][name]" required="required">
                                        <option value="">Select Item</option>
                                        @forelse($stockItem as $item)
                                            <option value="{{ $item->id }}">{{ $item->name }}{{ $item->unitDetail ? ' ('.$item->unitDetail->name.')' : '' }}</option>
                                        @empty
                                            <option value="">No Items Found</option>
                                        @endforelse
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 mb-2">
                            <div class="row">
                                <label class="col-4 col-sm-3 col-form-label" for="variant${i}">Variant</label>
                                <div class="col-8 col-sm-9">
                                    <select onchange="onVariantChange(${i})" class="form-control form-control-sm js-example-basic-single" id="variant${i}"
                                        name="item[${i}][variant_id]" required="required">
                                        <option value="">Select Variant</option>
                                    </select>
                                    <small class="text-muted" id="variantInfo${i}"></small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row px-4">
                        <div class="col-12 col-sm-4 mb-2">
                            <div class="row">
                                <label class="col-5 col-form-label" for="rate${i}">Rate</label>
                                <div class="col-7">
                                    <input id="rate${i}" onkeyup="getAmount(${i})" type="number" step="any" min="0" class="form-control form-control-sm" name="item[${i}][rate]" placeholder="Enter Rate" required="required" autocomplete="off"/>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-4 mb-2">
                            <div class="row">
                                <label class="col-5 col-form-label" for="quantity${i}">Quantity</label>
                                <div class="col-7">
                                    <input id="quantity${i}" onkeyup="getAmount(${i})" type="number" step="any" min="0.01" class="form-control form-control-sm"
                                        name="item[${i}][quantity]" placeholder="Enter Quantity" required="required" autocomplete="off"/>
                                </div>
                            </div>    
                        </div>
                        <div class="col-12 col-sm-4 mb-2"> 
                            <div class="row">   
                                <label class="col-5 col-form-label" for="amount${i}">AMOUNT</label>
                                <div class="col-7">
                                    <input id="amount${i}" onkeyup="getRate(${i})" type="number" step="any" min="0" class="form-control form-control-sm"
                                        name="item[${i}][amount]" placeholder="(Qty x Rate)" required="required" autocomplete="off"/>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-4 mb-2">
                            <div class="row">
                                <label class="col-5 col-form-label" for="basic-default-discount${i}">Discount(%)</label>
                                <div class="col-7">
                                    <input onkeyup="discount(${i})" type="number" step="any" min="0" value="0" class="form-control form-control-sm"
                                        id="basic-default-discount${i}" name="item[${i}][discount]" placeholder="Enter Discount %" autocomplete="off"/>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-4 mb-2">
                            <div class="row">
                                <label class="col-5 col-form-label" for="basic-default-damount${i}">DISCOUNT (TK)</label>
                                <div class="col-7">
                                    <input type="number" name="item[${i}][damount]" value="0" class="form-control form-control-sm"
                                        step="any" id="basic-default-damount${i}" readonly="readonly" />
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-4 mb-2">
                            <div class="row">
                                <label class="col-5 col-form-label" for="basic-default-amountwithtax${i}">Total Amount</label>
                                <div class="col-7">
                                    <input type="number" class="form-control form-control-sm total" readonly="readonly"
                                        id="basic-default-amountwithtax${i}" name="item[${i}][amountwithtax]"
                                        step="any" required="required"/>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>`;
            $('#dynamic_field').append(salesNewItemForm);
            i++;
            $('.js-example-basic-single').select2({ width: '100%' });
        }

        function removeItemOnSalesOrder(x) {
            $('#key' + x).remove();
            var total = 0;
            $(".total").each(function () {
                total += parseFloat($(this).val()) || 0;
            });
            var extra_discount = parseFloat($(`#extra_discount`).val()) || 0;
            $(`#payable_amount`).val((total - extra_discount).toFixed(2));
            getBalanceAmount();
        }
    </script>

@endsection
