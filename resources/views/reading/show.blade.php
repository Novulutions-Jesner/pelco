@extends('layouts.app')

@section('content')
<div class="container">
    <div class="print-controls" style="display: grid; grid-template-columns: repeat(2, auto); gap: 12px; margin: 50px auto; width: fit-content;">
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

        @if(!$isReRead['status'])
            <button 
                class="download-js" 
                data-target="#bill" 
                data-filename="{{$data['bill']['reference_no']}}" 
                style="background-color: #32667e; color: white; padding: 12px 40px; text-align:center; text-transform: uppercase; display: flex; align-items: center; gap: 8px; border: none; border-radius: 5px; cursor: pointer;">
                <i style="font-size: 15px;" class='bx bxs-download'></i> Download
            </button>
            @if($data['bill']['isPaid'] == false && $isReRead['isLatest'])
                <button 
                    class="reRead" 
                    style="text-align: center; background-color: #32667e; color: white; padding: 12px 40px; text-align:center; text-transform: uppercase; display: flex; align-items: center; gap: 8px; border: none; border-radius: 5px; cursor: pointer;">
                    <i style="font-size: 15px;" class='bx bxs-printer'></i> Re Read
                </button>
            @endif
            <button 
                class="print-js" 
                style="text-align: center; background-color: #32667e; color: white; padding: 12px 40px; text-align:center; text-transform: uppercase; display: flex; align-items: center; gap: 8px; border: none; border-radius: 5px; cursor: pointer;">
                <i style="font-size: 15px;" class='bx bxs-printer'></i> Print Bill
            </button>
        @endif
    </div>
    @if($isReRead['status'])
        <div class="d-flex justify-content-center text-center">
            <div style="font-size: 14px;" class="alert alert-danger px-4 text-uppercase fw-bold">
                This bill has been discarded as it has already been re-read. <br>
                Please refer to the re-read bill with reference number: 
                <a style="color: inherit;" href="{{ route('reading.show', ['reference_no' => $isReRead['reference_no']]) }}">
                    {{ $isReRead['reference_no'] }}
                </a>.
            </div>
        </div>
    @endif
    <div style="padding-bottom: 50px">
        @include('bill.main', [
            'solo' => false,
            'data' => $data    
        ])
    </div>
    <div class="modal fade" id="reReadModal" tabindex="-1" aria-labelledby="reReadModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h6 class="modal-title text-uppercase fw-bold" id="reReadModalLabel">Confirm to Re-Read?</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-uppercase fw-medium alert alert-danger text-center" style="font-size: 14px;">Once you proceed, the current bill will be discarded and replaced with an updated version</p>
                </div>
                <div class="modal-footer">
                    <button type="button" style="font-size: 14px; background-color: #32667e !important" class="btn btn-primary text-uppercase fw-medium px-4 py-2" id="confirmReRead">Yes, Proceed</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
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

        .web-logo {
            display: block !important;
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

@section('script')
<script>
$(function () {
    @if (session('alert'))
        setTimeout(() => {
            let alertData = @json(session('alert'));
            alert(alertData.status, alertData.message);
        }, 100);
    @endif

    const reference_no = '{{$reference_no}}';

    if (window.opener && window.opener !== window) {
        $('#goBackButton').on('click', function (e) {
            e.preventDefault();
            window.close(); 
        });
    }

    let selectedBillId = null; 

    $(document).on('click', '.reRead', function() {
        selectedBillId = $(this).data('bill-id');
        $('#reReadModal').modal('show');
    });

    $('#confirmReRead').on('click', function() {
        $('#reReadModal').modal('hide');
        const redirect = `{{ route('reading.index') }}?re-read=true&reference_no=${encodeURIComponent(reference_no)}`;
        console.log(redirect);
        setTimeout(() => {
            window.location.href = redirect;
        }, 1000);
    });

    $('.print-js').on('click', function () {
        const billContent = document.getElementById('bill');
        if (!billContent) return;

        const originalContent = document.body.innerHTML;

        const printContent = `
            <style>
                body {
                    font-family: monospace;
                    font-size: 10px;
                    font-weight: 600;
                    padding: 0;
                    margin: 0;
                }
                svg {
                    width: 80px !important;
                }
                .print-logo {
                    width: 100px;
                    margin: 0 auto 10px auto !important;
                    display: block !important;
                }
            </style>
            ${billContent.innerHTML}
        `;

        document.body.innerHTML = printContent;

        window.print();

        window.onafterprint = function () {
            document.body.innerHTML = originalContent;
            location.reload(); 
        };
    });

});
</script>
@endsection