@extends('layouts.app')

@section('content')
    <main class="main">
        <div class="responsive-wrapper">
            <div class="main-header d-flex justify-content-between">
                <h1>
                     @php
                        $title = [
                            'accounts' => 'Account Properties',
                            'bills' => "Billing and Payments | " . ($account_no ?? ''),
                            'receipt' => ($reference_no ?? ''),
                        ];
                    @endphp

                    {!! $title[$viewer] ?? '' !!}
                </h1>

                 @if($viewer == 'bills')
                    <a href="{{ route('account-overview.bills') }}" 
                        class="btn btn-outline-primary px-5 py-3 text-uppercase">
                        Go Back
                    </a>
                @endif

                @if($viewer == 'receipt')
                    <div class="print-controls">
                        @php
                            $previousUrl = url()->previous();
                            $currentUrl = url()->current();
                            $fallbackUrl = Auth::user()->user_type == 'client' ? route('account-overview.show') : route('reading.index');
                            $backUrl = ($previousUrl !== $currentUrl) ? $previousUrl : $fallbackUrl;
                        @endphp

                        <a href="{{$backUrl}}" 
                            id="goBackButton"
                            style="border: 1px solid #32667e; padding: 12px 40px; text-align:center; text-transform: uppercase; display: flex; align-items: center; gap: 8px; text-decoration: none; color: #32667e; background-color: transparent; border-radius: 5px;">
                            <i style="font-size: 15px;" class='bx bx-left-arrow-alt'></i> Go Back
                        </a>
                    </div>
                @endif
            </div>
            @if($viewer == 'accounts')
                <div class="inner-content mt-5 pb-5">
                    <table class="w-100 table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Account No.</th>
                                <th>Meter No</th>
                                <th>Address</th>
                                <th>Property Type</th>
                                <th>Date Connected</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>

                @section('script')
                    <script>
                        $(function() {
                            const url = '{{ route(Route::currentRouteName()) }}';
                    
                            let table = $('table').DataTable({
                                processing: true,
                                serverSide: true,
                                ajax: url,
                                columns: [
                                    { data: 'id', name: 'id' }, 
                                    { data: 'account_no', name: 'account_no' }, 
                                    { data: 'meter_no', name: 'meter_no' },
                                    { data: 'address', name: 'address' },
                                    { data: 'property_type', name: 'property_type' },
                                    { data: 'date_connected', name: 'date_connected' },
                                    { data: 'actions', name: 'actions', orderable: false, searchable: false } 
                                ],
                                responsive: true,
                                order: [[0, 'desc']],
                                scrollX: true
                            });
                    
                        });
                    </script>
                @endsection
            @endif

            @if($viewer == 'bills')
                <div class="inner-content mt-5 pb-5">
                    <ul class="nav nav-pills mb-5" id="pills-tab" role="tablist">
                        @foreach(['unpaid' => 'Unpaid', 'paid' => 'Paid'] as $key => $label)
                            <li class="nav-item" role="presentation">
                                <a
                                    class="nav-link text-uppercase  {{ $view == $key ? 'active' : '' }}" 
                                    id="pills-{{ $key }}-tab" 
                                    href="{{ route('account-overview.bills', ['account_no' => $account_no, 'view' => $key]) }}"
                                >
                                    {{ $label }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <table class="w-100 table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Billing Period</th>
                                <th>Bill Date</th>
                                <th>Amount</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
                @section('script')
                    <script>
                        $(function() {
                            const url = '{{ route(Route::currentRouteName()) }}';
                    
                            let table = $('table').DataTable({
                                processing: true,
                                serverSide: true,
                                ajax: {
                                    url: url,
                                    data: {
                                        account_no: '{{ $account_no }}',
                                        view: '{{ $view }}'
                                    }
                                },
                                columns: [
                                    { data: 'id', name: 'id' }, 
                                    { data: 'billing_period', name: 'billing_period' }, 
                                    { data: 'bill_date', name: 'bill_date' },
                                    { data: 'amount', name: 'amount' },
                                    { data: 'due_date', name: 'due_date' },
                                    { data: 'status', name: 'status' },
                                    { data: 'actions', name: 'actions', orderable: false, searchable: false } 
                                ],
                                responsive: true,
                                order: [[0, 'desc']],
                                scrollX: true
                            });
                        });
                    </script>
                @endsection
            @endif

            @if($viewer == 'receipt')
                <div style="padding-bottom: 50px; margin-top: 50px">
                    @include('bill.main', [
                        'solo' => false,
                        'data' => $data    
                    ])
                </div>
            @endif
        </div>
    </main>
    <style>

        body * {    
            font-family: Verdana, Geneva, Tahoma, sans-serif;
            font-size: 13px;
        }

        @import url("https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap");

        .web-logo {
            width: 100px;
            margin: 0 auto 10px auto !important;
        }

        .print-logo {
            display: none !important;
        }

        .emp {
            background-color: #000;
            padding: 8px 10px 8px 10px;
            color: #fff;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 20px !important;
        }

        @media print {
            
            @page {
                margin: 0mm 5mm 0mm 0mm;
            }
    
            body * {
                padding: 0px !important;
                box-shadow: none !important;
                visibility: visible !important;
                font-size: 10px !important;
                font-weight: 800;
                font-family: monospace;
            }
    
            header, .print-controls {
                display: none !important;
            }
    
            .isPaid {
                display: none;
                visibility: hidden;
            }

            svg {
                width: 80px !important;
            }

            .web-logo {
                display: none !important;
            }

            .print-logo {
                width: 100px;
                margin: 0 auto 10px auto !important;
                display: block !important;
            }
            
        }
    </style>
@endsection

