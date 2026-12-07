@extends('layouts/contentNavbarLayout')

@section('title', 'Purchase Details')

@section('content')

    <div class="row justify-content-center">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex items-center justify-content-between">
                    <span>{{ __('Purchase Details') }}</span>
                    <div>
                        @if(!empty($data))
                            <a href="{{ route('purchase-update', ['id' => $data[0]['sales_id']]) }}" class="btn btn-primary btn-sm">Edit</a>
                        @endif
                        <a href="{{ route('purchase-list') }}" class="btn btn-outline-secondary btn-sm">Back to List</a>
                    </div>
                </div>
                
                @if(empty($data)) 
                    <div class="card-body"><h3>Data Not Found</h3></div>
                @else
                @php $data = $data[0]; @endphp
                <div class="card-body">
                    @include('alerts.alert')
                    <div class="card mb-3">
                        <div class="table-responsive text-nowrap">
                            <table class="table table-bordered">
                                <tr>
                                    <th style="width: 220px;">DATE</th>
                                    <td>{{ $data['date'] }}</td>
                                </tr>
                                <tr>
                                    <th>VOUCHER NO</th>
                                    <td>{{ $data['voucher_no'] }}</td>
                                </tr>
                                <tr>
                                    <th>LEDGER NAME</th>
                                    <td>{{ $data['ledger_name'] }}</td>
                                </tr>
                                <tr>
                                    <th>Amount</th>
                                    <td>{{ $data['total_amount'] }} Tk</td>
                                </tr>
                                <tr>
                                    <th>Paid Amount</th>
                                    <td>{{ $data['paid_amount'] }} Tk</td>
                                </tr>
                                <tr>
                                    <th>Narration/Remarks</th>
                                    <td>{{ $data['narration'] ?? null }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <div class="card-header d-flex items-center justify-content-between px-0">
                        <span>{{ __('Item Details') }}</span>
                    </div>
                    
                    <div class="card">
                        <div class="table-responsive text-nowrap">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Item Name</th>
                                        <th>Variant (Category Layers)</th>
                                        <th>Unit</th>
                                        <th class="text-end">Quantity</th>
                                        <th class="text-end">Rate</th>
                                        <th class="text-end">AMOUNT</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($data['purchase_items'] as $value)
                                       <tr>
                                            <td>{{ $value['name'] }}</td>
                                            <td>{{ $value['variant_label'] ?? '-' }}</td>
                                            <td>{{ $value['unit_name'] ?? '-' }}</td>
                                            <td class="text-end">{{ $value['purchase_quantity'] }}</td>
                                            <td class="text-end">{{ $value['rate'] }}</td>
                                            <td class="text-end">{{ $value['amount'] }} Tk</td>
                                        </tr>
                                    @endforeach
                                    <tr>
                                        <td class="text-end fw-bold" colspan="5">Gross Amount</td>
                                        <td class="text-end fw-bold">{{ $data['total_amount'] }} Tk</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>                        
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>

@endsection
