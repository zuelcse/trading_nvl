@extends('layouts/contentNavbarLayout')

@section('title', 'Purchase Update')

@section('content')

    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex items-center justify-content-between">
                    <span>{{ __('Purchase Update') }}</span>
                    <a href="{{ url('/purchase/list') }}" class="btn btn-outline-secondary btn-sm float-left">
                        Go Back
                    </a>
                </div>
                
                <div class="card-body">
                    @include('alerts.alert')
                    <form method="POST" action="{{route('purchase-update', ['id' => $data[0]['sales_id']])}}">
                        @csrf
                        <div class="mb-4 p-4 border border-secondary">
                            <div class="row">
                                <div class="col-12 col-sm-6 mb-2">
                                    <div class="row">
                                        <label class="col-sm-4 col-form-label">Voucher No.</label>
                                        <div class="col-sm-8">
                                            <span class="form-control form-control-sm bg-secondary-subtle">{{ $data[0]['voucher_no'] }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12 col-sm-6 mb-2">
                                   <div class="row">
                                        <label class="col-sm-4 col-form-label" for="basic-default-date">Date</label>
                                        <div class="col-sm-8">
                                            <input type="date" class="form-control form-control-sm" id="basic-default-date"
                                                name="date" value="{{ $data[0]['date'] }}" required="required"/>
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
                                                    <option value="{{ $item->id }}" {{ $item->id == $data[0]['debit_head'] ? 'selected' : '' }}>{{ $item->alias.'-'.$item->name }}</option>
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
                            @php $lastIdx = 0; @endphp
                            @foreach ($data[0]['sales_items'] as $ikey => $ivalue)
                                @php
                                    $lastIdx = $ikey;
                                    $rowVariants = $variantsMap[$ivalue['item_id']] ?? [];
                                @endphp
                                <div id="key{{$ikey}}" class="mt-2 mb-2 pb-2 border border-secondary">
                                    @if($ikey != 0)
                                        <div class="row px-4 pt-2">
                                            <div class="col-12 d-flex justify-content-end">
                                                <button type="button" onclick="removeItemOnSalesOrder({{$ikey}})" class="btn btn-danger btn-sm">X</button>
                                            </div>
                                        </div>
                                    @endif
                                    <div class="row px-4 pt-3">
                                        <input type="hidden" name="item[{{$ikey}}][id]" value="{{$ivalue['id']}}"/>
                                        <div class="col-12 col-sm-6 mb-2">
                                            <div class="row">
                                                <label class="col-4 col-sm-3 col-form-label" for="items{{$ikey}}">Item</label>
                                                <div class="col-8 col-sm-9">
                                                    <select onchange="onItemChange({{$ikey}})" class="form-control form-control-sm items js-example-basic-single" id="items{{$ikey}}"
                                                        name="item[{{$ikey}}][name]" required="required">
                                                        <option value="">Select Item</option>
                                                        @forelse($stockItem as $item)
                                                            <option value="{{ $item->id }}" {{ $item->id == $ivalue['item_id'] ? 'selected' : '' }}>
                                                                {{ $item->name }}{{ $item->unitDetail ? ' ('.$item->unitDetail->name.')' : '' }}
                                                            </option>
                                                        @empty
                                                            <option value="">No Items Found</option>
                                                        @endforelse
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-12 col-sm-6 mb-2">
                                            <div class="row">
                                                <label class="col-4 col-sm-3 col-form-label" for="variant{{$ikey}}">Variant</label>
                                                <div class="col-8 col-sm-9">
                                                    <select onchange="onVariantChange({{$ikey}}, false)" class="form-control form-control-sm js-example-basic-single" id="variant{{$ikey}}"
                                                        name="item[{{$ikey}}][variant_id]" required="required">
                                                        <option value="">Select Variant</option>
                                                        @foreach($rowVariants as $rv)
                                                            <option value="{{ $rv['id'] }}" {{ (string)$rv['id'] === (string)$ivalue['variant_id'] ? 'selected' : '' }}>
                                                                {{ $rv['label'] }}{{ $rv['barcode'] ? ' ['.$rv['barcode'].']' : '' }} (Stock: {{ $rv['stock_quantity'] }})
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <small class="text-muted" id="variantInfo{{$ikey}}"></small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row px-4">
                                        <div class="col-12 col-sm-4 mb-2">
                                            <div class="row">
                                                <label class="col-4 col-form-label" for="rate{{$ikey}}">Rate</label>
                                                <div class="col-8">
                                                    <input id="rate{{$ikey}}" onkeyup="getAmount({{$ikey}})" type="number" step="any" min="0" class="form-control form-control-sm" name="item[{{$ikey}}][rate]" placeholder="Enter Rate" autocomplete="off" value="{{$ivalue['rate']}}" required/>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-12 col-sm-4 mb-2">
                                            <div class="row">
                                                <label class="col-5 col-form-label" for="quantity{{$ikey}}">Quantity</label>
                                                <div class="col-7">
                                                    <input id="quantity{{$ikey}}" onkeyup="getAmount({{$ikey}})" type="number" step="any" min="0.01" class="form-control form-control-sm"
                                                        name="item[{{$ikey}}][quantity]" placeholder="Enter Quantity" required="required" autocomplete="off" value="{{$ivalue['purchase_quantity']}}" />
                                                </div>
                                            </div>    
                                        </div>
                                        <div class="col-12 col-sm-4 mb-2"> 
                                            <div class="row">   
                                                <label class="col-5 col-form-label" for="amount{{$ikey}}">AMOUNT</label>
                                                <div class="col-7">
                                                    <input id="amount{{$ikey}}" onkeyup="getRate({{$ikey}})" type="number" step="any" min="0" class="form-control form-control-sm total"
                                                        name="item[{{$ikey}}][amount]" placeholder="(Qty x Rate)" required="required" autocomplete="off" value="{{ round($ivalue['rate'] * $ivalue['purchase_quantity'], 2) }}"/>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                            <div id="dynamic_field"></div>

                            <div class="row">
                                <div class="col-12 col-sm-6 mt-2">
                                    <button id="newItemOnEnter" type="button" class="btn btn-sm btn-secondary mb-1">Add New Item</button>
                                </div>
                                <div class="col-12 col-sm-6 mt-2">
                                    <div class="float-end btn btn-outline-info btn-sm">GRAND TOTAL : <span class="gran_total text-left" style="min-width: 50px">0</span></div>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <div class="mb-4">
                            <div class="mt-2 mb-2 border border-secondary p-4">
                                <div class="row">
                                    <div class="col-12 col-sm-6 mb-2">
                                        <div class="row">
                                            <label class="col-4 col-form-label" for="paid_amount">Paid</label>
                                            <div class="col-8">
                                                <input type="text" onkeyup="updateBalance()" class="form-control form-control-sm" id="paid_amount"
                                                    name="paid_amount" placeholder="Enter Paid Amount" autocomplete="off" value="{{$data[0]['paid_amount']}}"/>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-6 mb-2">
                                        <div class="row">
                                            <label class="col-4 col-form-label" for="balance">Balance</label>
                                            <div class="col-8">
                                                <input type="text" class="form-control form-control-sm" id="balance"
                                                    name="balance" placeholder="Balance" readonly="readonly"/>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 mb-2">
                                        <div class="row">
                                            <label class="col-12 col-sm-3 col-form-label" for="narration_remarks">Narration/Remarks</label>
                                            <div class="col-12 col-sm-9">
                                                <textarea name="narration_remarks" id="narration_remarks" class="form-control form-control-sm">{{$data[0]['narration']}}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <div class="row mt-3">
                            <div class="col-sm-12">
                                <button type="submit" class="btn btn-primary active d-table m-0 m-auto" onclick="return confirm('Are you want to proceed?')">Update</button>
                            </div>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        const ITEM_VARIANTS_MAP = @json($variantsMap);

        $(document).ready(function() {
            discount(0);
        });

        function onItemChange(idx) {
            const itemId = $(`#items${idx}`).val();
            const $variant = $(`#variant${idx}`);
            $variant.empty().append('<option value="">Select Variant</option>');
            $(`#variantInfo${idx}`).text('');

            const list = ITEM_VARIANTS_MAP[itemId] || [];
            list.forEach(function (v) {
                $variant.append(new Option(`${v.label}${v.barcode ? ' [' + v.barcode + ']' : ''} (Stock: ${v.stock_quantity})`, v.id));
            });

            if (list.length === 1) {
                $variant.val(String(list[0].id)).trigger('change');
                onVariantChange(idx, true);
            } else {
                $variant.trigger('change');
            }
        }

        function onVariantChange(idx, updateRate = true) {
            const itemId = $(`#items${idx}`).val();
            const variantId = $(`#variant${idx}`).val();
            const list = ITEM_VARIANTS_MAP[itemId] || [];
            const found = list.find(v => String(v.id) === String(variantId));

            if (found) {
                $(`#variantInfo${idx}`).text(`Unit: ${found.unit_name || '-'} | Current Stock: ${found.stock_quantity}`);
                if (updateRate) {
                    const defaultRate = found.purchase_rate > 0 ? found.purchase_rate : found.sales_rate;
                    $(`#rate${idx}`).val(defaultRate);
                    if (!$(`#quantity${idx}`).val()) {
                        $(`#quantity${idx}`).val(1);
                    }
                    getAmount(idx);
                }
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

        function updateBalance() {
            var total = parseFloat($('.gran_total').text()) || 0;
            var paid = parseFloat($('#paid_amount').val()) || 0;
            $('#balance').val((paid - total).toFixed(2));
        }

        function discount(idx) {
            var total = 0;
            $(".total").each(function() {
                total += parseFloat($(this).val()) || 0;
            });
            $(`.gran_total`).html(total.toFixed(2));
            updateBalance();
        }
    
        let i = {{ $lastIdx + 1 }};
        function newItemOnSalesOrder() {
            let salesNewItemForm =
                `<div id="key${i}" class="mt-2 mb-2 pb-2 border border-secondary">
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
                                    <select onchange="onVariantChange(${i}, true)" class="form-control form-control-sm js-example-basic-single" id="variant${i}"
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
                                <label class="col-4 col-form-label" for="rate${i}">Rate</label>
                                <div class="col-8">
                                    <input id="rate${i}" onkeyup="getAmount(${i})" type="number" step="any" min="0" class="form-control form-control-sm" 
                                        name="item[${i}][rate]" placeholder="Enter Rate" required="required" autocomplete="off"/>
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
                                    <input id="amount${i}" onkeyup="getRate(${i})" type="number" step="any" min="0" class="form-control form-control-sm total"
                                        name="item[${i}][amount]" placeholder="(Qty x Rate)" required="required" autocomplete="off"/>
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
            discount(0);
        }
    </script>

@endsection
