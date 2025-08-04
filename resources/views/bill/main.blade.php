<div id="bill" style="margin-top: 30px">
    <div class="bill-container">
        <div style="position: relative; width: 100%; max-width: 450px; margin: 0 auto; padding: 25px; background: white; border-radius: 5px; box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);">
            @if($data['bill']['isPaid'] == true)
                <div class="isPaid" style="padding: 10px 30px 10px 30px; position: absolute; right: -10px; top: 4px; text-transform: uppercase; color: red; letter-spacing: 3px; font-size: 12px; font-weight: 600">
                    PAID
                </div>
            @endif

            @include('bill.header', [
                'solo' => $solo,
                'info' => $data['company_information']    
            ])
            <div style="text-align:center; text-transform: uppercase; font-size: 16px; margin: 10px 0 10px 0;">
                <p style="font-size: 22px; text-transform: uppercase; margin: 0; text-transform: uppercase; font-weight: 600">Statement of Account</p>
            </div>
            <div style="width: 100%; height: 1px; margin: 10px 0 10px 0; border-bottom: 1px dashed black;"></div>                                     
            <div>
                <div style="font-size: 10px; text-transform: uppercase; display: flex; flex-direction: column; gap: 1px;">
                    <div class="oversized" style="margin: 4px 0 0 0; display: flex; gap: 5px; align-items: center;">
                        <div style="font-size: 20px; font-weight: 600">Account No. </div>
                        <div style="font-size: 20px; font-weight: 600">{{$data['client']['account_no'] ?? ''}}</div>
                    </div>
                    <div class="oversized" style="margin: 4px 0 0 0; display: flex; align-items: center;">
                        <div style="font-size: 20px; font-weight: 600">{{$data['client']['name']}}</div>
                    </div>
                    <div style="margin: 4px 0 0 0; display: flex;">
                        <div style="font-size: 15px;">{{$data['client']['address'] ?? ''}}</div>
                    </div>
                    <div style="margin: 4px 0 0 0; display: flex; gap: 10px;">
                        <div style="font-size: 18px;">Meter No: </div>
                        <div style="font-size: 18px;">{{$data['client']['meter_serial_no']}}</div>
                    </div>                
                </div>
            </div>
            <div>
                <div style="width: 100%; height: 1px; margin: 15px 0 10px 0; border-bottom: 1px dashed black; position: relative; display: flex; justify-content: center; align-items: center;">
                    <h6 style="font-weight: bold; text-align: center; text-transform: uppercase; margin-bottom: 0px; margin-top: 10px; position: absolute; top: -17px; background-color: #fff; padding: 0 10px 0 10px;">Current Billing Info</h6>
                </div>                    
                <div style="text-align: center; text-transform: uppercase;">
                    <div style="margin: 4px 0 0 0; display: flex; justify-content: space-between;">
                        <div>Bill Date</div>
                        <div>{{\Carbon\Carbon::parse($data['bill']['bill_period_to'])->format('m/d/Y')}}</div>
                    </div>
                    <div style="margin: 4px 0 0 0; display: flex; justify-content: space-between;">
                        <div>Period</div>
                        <div>{{\Carbon\Carbon::parse($data['bill']['bill_period_from'])->format('m/d/Y') . ' TO ' . \Carbon\Carbon::parse($data['bill']['bill_period_to'])->format('m/d/Y')}}</div>
                    </div>
                    <div style="margin: 4px 0 0 0; display: flex; justify-content: space-between;">
                        <div>Due Date</div>
                        <div>{{\Carbon\Carbon::parse($data['bill']['due_date'])->format('m/d/Y')}}</div>
                    </div>
                    <div class="oversized-2" style="text-align: center; margin: 10px 0 10px 0; font-size: 10px; font-weight: 800; font-style: italic; color:rgb(91, 91, 91)">
                        <ul style="list-style: none !important">
                            <li>> Office - Last working day of the month</li>
                            <li>> Online - Last day of the month</li>
                        </ul>
                    </div>
                    <div style="margin: 4px 0 0 0; display: flex; justify-content: space-between;">
                        <div>Disconnection Date</div>
                        <div>{{\Carbon\Carbon::parse($data['bill']['disconnection_date'])->format('m/d/Y')}}</div>
                    </div>
                </div>
            </div>
            <div style="width: 100%; height: 1px; margin: 10px 0 10px 0; border-bottom: 1px dashed black;"></div>                    
            <div>
                <div style="display: flex; justify-content: space-between;">
                    <div style="text-transform: uppercase">Present Reading</div>
                    <div style="text-transform: uppercase">{{$data['bill']['present_reading'] ?? '0'}}</div>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <div style="text-transform: uppercase">Previous Reading</div>
                    <div style="text-transform: uppercase">{{$data['bill']['previous_reading'] ?? 'N/A'}}</div>
                </div>
                <div class="oversized" style="display: flex; justify-content: space-between; margin-top: 5px">
                    <div style="font-size: 20px; font-weight: 800; text-transform: uppercase">Cub. M Used</div>
                    <div style="font-size: 20px; font-weight: 800; text-transform: uppercase">{{$data['bill']['consumption']}}</div>
                </div>
            </div>
            <div style="margin: 5px 0 5px 0; width: 100%; height: 1px; border-bottom: 1px dashed black;"></div>                    
            <div>
                <div style="display: flex; justify-content: space-between;">
                    <div style="text-transform: uppercase">Basic Charge</div>
                    <div style="text-transform: uppercase">{{$data['bill']['basic_charge']}}</div>
                </div>

                @php
                    $breakdowns = $data['breakdowns'];
                    $arrears = $data['bill']['arrears'];
                @endphp


                @forelse($breakdowns as $breakdown)
                    @php
                        if (strtolower($breakdown['name']) === 'advance') {
                            continue;
                        }
                    @endphp
                    <div style="display: flex; justify-content: space-between;">
                        <div style="text-transform: uppercase">{{$breakdown['name']}}</div>
                        <div style="text-transform: uppercase">{{$breakdown['amount']}}</div>
                    </div>
                    @empty

                @endforelse

                @php
                    $discounts = $data['discounts'];
                    $totalDiscount = $data['bill']['discount'];
                @endphp

                @forelse($discounts as $discount)
                    <div style="display: flex; justify-content: space-between;">
                        <div style="text-transform: uppercase">{{$discount['name']}}</div>
                        <div style="text-transform: uppercase">- ({{$discount['amount']}})</div>
                    </div>
                @empty

                @endforelse
                <div style="display: flex; justify-content: space-between;">
                    <div style="text-transform: uppercase;">2% Franchise Tax:</div>
                    <div style="text-transform: uppercase;">0</div>
                </div>
            </div>
            <div style="margin: 5px 0 5px 0; width: 100%; height: 1px; border-bottom: 1px dashed black;"></div>                    
            <div class="oversized" style="display: flex; justify-content: space-between; margin: 5px 0 5px 0;">
                <div style="font-size: 20px; font-weight: 800; text-transform: uppercase">Current Billing:</div>
                <div style="font-size: 20px; font-weight: 800; text-transform: uppercase">{{number_format($data['bill']['current_billing'], 2)}}</div>
            </div>
            @if($arrears != 0)
                <div style="display: flex; justify-content: space-between;">
                    <div style="text-transform: uppercase;">Arrears:</div>
                    <div style="text-transform: uppercase;">{{$arrears}}</div>
                </div>
            @endif
            @forelse($breakdowns as $breakdown)
                @php
                    if (strtolower($breakdown['name']) != 'advance') {
                        continue;
                    }
                @endphp
                <div style="display: flex; justify-content: space-between;">
                    <div style="text-transform: uppercase">{{$breakdown['name']}}</div>
                    <div style="text-transform: uppercase">- ({{$breakdown['amount']}})</div>
                </div>
                @empty
            @endforelse
            <div style="margin: 5px 0 5px 0; width: 100%; height: 1px; border-bottom: 1px dashed black;"></div>                    
            <div class="oversized" style="display: flex; justify-content: space-between; align-items: center;">
                <div style="text-transform: uppercase; font-size: 20px; font-weight: 800;">Amount Due:</div>
                <div style="text-transform: uppercase; font-size: 20px; font-weight: 800;">{{number_format($data['bill']['amount_due'], 2)}} </div>
            </div>
            <div style="margin: 5px 0 0 0; display: flex; justify-content: space-between; align-items: center;">
                <div style="text-transform: uppercase;">Payment After Due Date</div>
                <div style="text-transform: uppercase;"></div>
            </div>
            <div style="margin: 5px 0 0 0; display: flex; justify-content: space-between; align-items: center;">
                <div style="text-transform: uppercase;">Penalty Date: </div>
                <div style="text-transform: uppercase;">
                    {{\Carbon\Carbon::parse($data['bill']['due_date'])->format('m/d/Y')}}
                </div>
            </div>
            <div style="margin: 5px 0 0 0; display: flex; justify-content: space-between; align-items: center;">
                <div style="text-transform: uppercase;">Penalty Amt: </div>
                <div style="text-transform: uppercase;">
                    {{number_format($data['bill']['penalty'], 2)}}
                </div>
            </div>
            <div class="oversized" style="margin: 5px 0 0 0; display: flex; justify-content: space-between; align-items: center;">
                <div style="text-transform: uppercase; font-size: 20px; font-weight: 800;">Amount After Due:</div>
                <div style="text-transform: uppercase; font-size: 20px; font-weight: 800;">
                    {{number_format($data['bill']['amount_after_due'], 2)}}
                </div>
            </div>
            <div style="margin: 8px 0 5px 0; width: 100%; height: 1px; border-bottom: 1px dashed black;"></div>                    
            <div style="margin: 5px 0 5px 0; width: 100%; height: 1px; border-bottom: 1px dashed black;"></div>                    
            <h6 style="font-weight: bold; text-transform: uppercase; text-align: center; margin-top: 10px; margin-bottom: 10px;">6 months Consumption History</h6>
            <div style="display: flex; justify-content: space-between; align-items: center; font-size: 12px; text-transform: uppercase;">
                @foreach($data['previousConsumption'] as $prevConsump)
                    <div style="text-align: center;">
                        <div>
                            {{$prevConsump['month']}}
                        </div>
                        <div>
                            {{$prevConsump['value']}}
                        </div>
                    </div>
                @endforeach
            </div>
            <div style="margin: 10px 0 5px 0; width: 100%; height: 1px; border-bottom: 1px dashed black;"></div>
            <h6 style="font-weight: bold; text-align: center; margin-top: 10px; margin-bottom: 10px;">Two (2) months of non-payment of bills mean AUTOMATIC DISCONNECTION</h6>
            <div style="margin: 5px 0 5px 0; width: 100%; height: 1px; border-bottom: 1px dashed black;"></div>
            <div style="margin: 5px 0 0 0; display: flex; justify-content: space-between; align-items: center;">
                <div style="text-transform: uppercase;">Bill No:</div>
                <div style="text-transform: uppercase;">{{$data['bill']['reference_no']}}</div>
            </div>
            <div style="margin: 5px 0 0 0; display: flex; justify-content: space-between; align-items: center;">
                <div style="text-transform: uppercase;">Meter Reader</div>
                <div style="text-transform: uppercase;">{{$data['bill']['reader_name']}}</div>
            </div>
            <div style="margin: 5px 0 0 0; display: flex; justify-content: space-between; align-items: center;">
                <div style="text-transform: uppercase;">Time Stamp: </div>
                <div style="text-transform: uppercase;">{{\Carbon\Carbon::now()->format('D M d H:i:s \G\M\TP Y')}}</div>
            </div>
            <div style="margin: 5px 0 5px 0; width: 100%; height: 1px; border-bottom: 1px dashed black;"></div>                    
            <div style="margin-top: 35px; display: flex; justify-content: center; gap: 35px;">
                <div>
                    {!! $qr_code !!}
                </div>
                <div>
                    <h6 style="font-weight: bold; text-transform: uppercase; text-align: left; margin-top: 0; margin-bottom: 5px;">Pay Now</h6>
                    <ol style="font-size: 10px; text-transform: uppercase; list-style-type: decimal; padding: 0; margin-top: 0px">
                        <li>Scan the QR code.</li>
                        <li>Choose a merchant on NovuPay.</li>
                        <li>Pay the total amount due.</li>
                        <li>Keep your receipt.</li>
                    </ol>                            
                </div>
            </div>
        
            @php
                $bill = $data['bill']['created_at'] ?? null;
                $start = $data['client']['sc_discount']['effective_date'] ?? null;
                $end = $data['client']['sc_discount']['expired_date'] ?? null;
            @endphp

            @php
                $remarks = [];

                if ($bill && $start && $end) {
                    $billDate = \Carbon\Carbon::parse($bill);
                    $startDate = \Carbon\Carbon::parse($start);
                    $endDate = \Carbon\Carbon::parse($end);

                    if ($billDate->between($startDate, $endDate) && $billDate->diffInMonths($endDate, false) <= 1) {
                        $remarks[] = 'senior citizen discount will expire on ' . $endDate->format('F d, Y') . ', renew now';
                    }
                }

                if (!empty($data['bill']['isHighConsumption'])) {
                    $remarks[] = 'high consumption';
                }

            @endphp

            @if (!empty($remarks))
                <div style="margin: 20px 0 16px 0; display: flex; justify-content: center; align-items: center;">
                    <div style="color: red; text-transform: uppercase; text-align: center; font-style: italic; font-weight: 500;">
                        REMARKS: {{ implodeWithAnd($remarks) }}
                    </div>
                </div>
            @endif
            <div style="margin: 10px 0 0 0; display: flex; justify-content: center; align-items: center;">
                <div class="remarker-note" style="background-color: #000; padding: 8px 10px; color: #fff; font-size: 12px; font-weight: 600; text-transform: uppercase; margin-bottom: 20px;">This is NOT valid as Official Receipt</div>
            </div>
            <div style="margin: 5px 0 5px 0; width: 100%; height: 1px; border-bottom: 1px dashed black;"></div>                    
        </div>                    
    </div>
</div>
<style>

    .print-controls {
        a, button {
            font-size: 14px !important;
            font-weight: 600;
        }
    }

    @import url("https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap");

    .web-logo {
        width: 90px;
        margin: 0 auto 10px auto !important;
    }

    .print-logo {
        display: none !important;
    }

    @media print {
        
        @page {
            margin: 0mm 5mm 10mm 0mm;
        }
        
        .oversized div {
            font-size: 15px !important;
            font-weight: 800 !important;
        }

        .oversized-2 ul li {
            font-size: 10px !important;
            font-weight: 800 !important;
        }

        body * {
            padding: 0px !important;
            box-shadow: none !important;
            visibility: visible !important;
            font-size: 10px !important;
            font-weight: 600;
            font-family: monospace;
        }

        .navbar, header, .print-controls {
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

        .remarker-note {
            color: #000 !important;
        }

        .print-logo {
            width: 100px;
            margin: 0 auto 10px auto !important;
            display: block !important;
        }
        
    }
</style>
