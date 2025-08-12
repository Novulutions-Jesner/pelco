@extends('layouts.app')

@section('content')
<main class="main">
    <div class="responsive-wrapper">
        <div class="main-header d-flex justify-content-between">
            <h1>Bill Payment</h1>
            <a href="{{ route('payments.index', ['filter' => 'unpaid']) }}" class="btn btn-outline-primary px-5 py-3 text-uppercase">
                Go Back
            </a>
        </div>
        <div class="inner-content mt-5 pb-5 mb-5">
            <form action="{{ route('payments.pay', ['reference_no' => $reference_no]) }}" method="POST">
                @csrf
                <div class="row">
                    <div class="col-12 col-md-6 mb-3">
                        @include('bill.main', [
                            'solo' => true,
                            'data' => $data     
                        ])
                    </div>
                    <div class="col-12 col-md-6 mb-3">
                        @if(!$data['bill']['isPaid'])
                            <div class="bg-danger d-flex align-items-center justify-content-between mt-4 p-3 text-uppercase fw-bold text-white">
                                Total Amount Due:
                                <h3 class="ms-2">
                                    PHP {{ number_format((float) ($payment['total_amount'] ?? 0), 2) }}
                                </h3>
                            </div>
                            <div class="card mt-4">
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label for="payor" class="form-label">Payor Name (optional)</label>
                                        <input type="text" class="form-control @error('payor') is-invalid @enderror" id="payor" name="payor" value="{{ old('payor') }}">
                                        @error('payor')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="mb-3">
                                        <div class="text-end">
                                            <label for="previous" class="form-label">Arrears</label>
                                            <h2>PHP {{ number_format((float) ($payment['arrears'] ?? 0), 2) }}</h2>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="text-end">
                                            <label for="total_charges" class="form-label">Current Billing</label>
                                            <h2 class="fw-bold">PHP {{ number_format($payment['current_billing'], 2) }}</h2>
                                        </div>
                                        @if($payment['advances'])
                                            <div class="text-end">
                                                <h6 class="text-primary" style="font-size: 12px;">- PHP {{ number_format($payment['advances'], 2) }} (ADVANCES)</h6>
                                            </div>
                                        @endif
                                        @if($payment['penalty'])
                                            <div class="d-flex justify-content-end w-100">
                                                <hr class="w-75">
                                            </div>
                                            <div class="text-end text-uppercase">
                                                <h6 class="text-danger fw-bold" style="font-size: 12px;">+ PHP {{ number_format((float)($payment['penalty'] ?? 0), 2) }} (PENALTY)</h6>
                                                <h6 class="text-primary fw-bold" style="font-size: 12px;">Due date was on {{ $payment['due_date'] }}</h6>
                                                <h6 class="text-primary fw-bold" style="font-size: 12px;">Today is {{ $payment['current_date'] }}</h6>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="d-flex justify-content-end align-items-center gap-3 mb-2">
                                        <div class="text-end">
                                            <label for="total_charges" class="form-label">Total Amount</label>
                                            <h1 class="fw-bold text-danger">PHP {{ number_format((float) ($payment['total_amount'] ?? 0), 2) }}</h1>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-end w-100">
                                        <hr class="w-75">
                                    </div>
                                    <div class="d-flex justify-content-end align-items-center gap-3 mb-4">
                                        <div class="text-end">
                                            <label for="payment_amount" class="form-label">Payment Amount</label>
                                            <input type="text" class="form-control form-control-lg text-end" id="payment_amount" name="payment_amount" value="{{ old('payment_amount', 0) }}">
                                            @error('payment_amount')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-end align-items-center gap-3 mb-3">
                                        <div class="text-end">
                                            <label for="changeAmount" class="form-label">Change</label>
                                            <h2 class="text-primary fw-bold" id="changeAmount">PHP 0.00</h2>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-end align-items-center gap-2 mb-1" id="isForAdvances">
                                    </div>
                                    <div class="d-flex justify-content-end gap-3 text-end my-5">
                                        <button type="submit" class="mb-3 btn btn-primary px-5 py-3 text-uppercase fw-bold" name="payment_type" value="cash">Pay Cash</button>
                                        <button class="mb-3 btn btn-outline-primary px-5 py-3 text-uppercase fw-bold" name="payment_type" value="online">Pay Online</button>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="bg-primary d-flex align-items-center justify-content-center mt-4 p-3 text-uppercase fw-bold text-white">
                                <h3 class="ms-2 mb-0 text-center">
                                    Already Paid
                                </h3>
                            </div>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </div>
</main>
@endsection

@section('script')
<script>
    $(function () {
        @if (session('alert'))
            setTimeout(() => {
                let alertData = @json(session('alert'));
                if (alertData.status === 'success' && alertData.payment_request) {
                    window.open(alertData.redirect, '_blank', 'width=1200,height=900,scrollbars=yes,resizable=yes');
                } else {
                    alert(alertData.status, alertData.message);
                }
            }, 100);
        @endif

        const isPaid = '{{$data["bill"]["isPaid"] == true}}';
        const total = '{{ (float) $payment["total_amount"] }}';

        $('#payment_amount')
            .val('0')
            .on('focus', function () {
                if ($(this).val() === '0') {
                    $(this).val('');
                }
            })
            .on('blur', function () {
                if ($(this).val().trim() === '') {
                    $(this).val('0');
                }
            })
            .on('input', function () {
                let input = $(this).val();
                input = input.replace(/[^0-9.]/g, '');

                if ((input.match(/\./g) || []).length > 1) {
                    input = input.substring(0, input.length - 1);
                }

                $(this).val(input);
                let value = parseFloat(input) || 0;
                let change = (value - total).toFixed(2);

                if (value < total) {
                    $('#changeAmount').text('PHP 0.00');
                    $('#isForAdvances').empty();
                } else {
                    $('#isForAdvances').html(`
                        <input type="checkbox" id="for_advances" name="for_advances" class="form-check-input mb-1" value="true">
                        <label for="for_advances" class="form-label mb-0">Save Change to Advance Payment</label>
                    `);
                    $('#changeAmount').text('PHP ' + change);
                }
            });
    });
</script>
@endsection
