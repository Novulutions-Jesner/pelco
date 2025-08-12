@extends('layouts.app')

@section('content')
    <main class="main">
        <div class="responsive-wrapper">
            <div class="inner-content mt-5 pb-5 mb-5">
                <div class="d-md-flex justify-content-center pb-5 gap-5">
                    <div class="mb-5" style="width: 100%">
                        <div class="card shadow border-0 p-2 pb-0 px-3" style="border-radius: 20px;">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label for="zone_no" class="form-label">Zone</label>
                                        <select name="zone_no" id="zone_no" class="form-select text-uppercase dropdown-toggle">
                                            <option value="all"> All Zones </option>
                                            @foreach($zones as $item)
                                                <option value="{{$item->zone}}"> {{$item->zone . ' - ' . $item->area}} </option>
                                            @endforeach
                                        </select>
                                        @error('zone_no')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="filter" class="form-label">Filter</label>
                                        <select name="filter" id="filter" class="form-select dropdown-toggle">
                                            <option value="50"> 50 </option>
                                            <option value="100"> 100 </option>
                                            <option value="300"> 300 </option>
                                            <option value="500"> 500 </option>
                                            <option value="700"> 700 </option>
                                            <option value="1000"> 1000 </option>
                                        </select>
                                        @error('filter')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="search_by" class="form-label">Search By</label>
                                        <select name="search_by" id="search_by" class="form-select dropdown-toggle text-uppercase">
                                            <option value="name"> Name </option>
                                            <option value="account_no">Account No</option>
                                            <option value="meter_serial_no">Meter No</option>
                                            <option value="read">Read Accounts</option>
                                            <option value="unread">Unread Accounts</option>
                                        </select>
                                        @error('search_by')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="search_parameter">
                                        <div class="col-md-12 mb-3">
                                            <label for="search" class="form-label">Search</label>
                                            <input type="text" name="search" id="search" class="form-control text-uppercase" placeholder="Tap to search...">
                                            @error('search')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mb-5" style="width: 100%">
                        <div class="concessionaire-result">
                            
                        </div>
                        <div class="concessionaire-list">

                        </d iv>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal fade" id="accountModal" data-bs-backdrop="static" tabindex="-1" aria-labelledby="accountModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" da>
                <div class="modal-content">
                    <div class="modal-header px-4">
                        <h5 class="modal-title text-uppercase" id="accountModalLabel"></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div id="accountModalBody">

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <style>
        .h-extend {
            height: 50px;
        }
    </style>
@endsection

@section('script')
<script>
    let selectedAccountNo = null;
    let offset = 0;
    const limit = 50;
    let isLoading = false;
    let hasMoreData = true;
    const isReRead = '{{$isReRead ? 'true' : 'false'}}';
    const reference_no = '{{$reference_no}}';

    $(function () {


        @if (session('alert'))
            setTimeout(() => {
                const { status, message } = @json(session('alert'));
                alert(status, message);
            }, 100);
        @endif

        const token = document.querySelector('meta[name="api-token"]').getAttribute('content');

        $(document).on('click', '.account-card', function () {

            const account = $(this).data('account');
            selectedAccountNo = account.account_no;

            $('#accountAlert').empty();

            $.ajax({
                url: `{{ route('api.meter.latest_bill', 'account_no') }}`.replace('account_no', selectedAccountNo),
                method: 'GET',
                data: {},
                headers: { Authorization: 'Bearer ' + token },
                success: function (response) {
                    console.log(response);
                    
                    const reading = response.reading ?? {}; 
                    console.log(reading);

                    const previousReading = parseFloat(reading.present_reading ?? 0);
                    const suggestedNextMonth = response.reading_month ?? '';
                    const sc_expired_date = reading.sc_expired_date ?? null;
                
                    $('#accountModal .modal-title').html('Proceed Reading');

                    let modalContent = `
                        <p class="mb-1"><strong class="text-uppercase">Account No:</strong> ${account.account_no}</p>
                        <p class="mb-1"><strong class="text-uppercase">Name:</strong> ${account.user?.name ?? 'N/A'}</p>
                        <p class="mb-1"><strong class="text-uppercase">Address:</strong> ${account.address ?? 'N/A'}</p>
                    `;
                    if (sc_expired_date != null) {
                        modalContent += `<div class="text-uppercase fw-bold mt-3 text-center py-2 px-3 alert alert-warning">Senior citizen discount will be expired on ${sc_expired_date}</div>`;
                    }
                    modalContent += `
                        <hr>
                        <div class="row mt-3">
                            @if(env('IS_TEST_READING')) 
                                <div class="col-md-12 mb-3">
                                    <label for="reading_month" class="form-label">Reading Month</label>
                                    <input type="date" class="form-control h-extend" id="reading_month" name="reading_month" value="${suggestedNextMonth}" placeholder="########">
                                </div>
                            @endif
                            <div class="col-md-12 mb-3">
                                <label for="present_reading" class="form-label">Present Reading</label>
                                <input type="number" class="form-control h-extend" id="present_reading" value="0" placeholder="########">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="previous_reading" class="form-label">Previous Reading</label>
                                <input type="text" class="form-control restricted h-extend" id="previous_reading" value="${previousReading}" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="consumption" class="form-label">Consumption</label>
                                <input type="text" class="form-control restricted h-extend" id="consumption" value="0" readonly>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label d-block">Mark as High Consumption</label>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="is_high_consumption" id="is_high_consumption_yes" value="yes">
                                    <label class="form-check-label" for="is_high_consumption_yes">Yes</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="is_high_consumption" id="is_high_consumption_no" value="no" checked>
                                    <label class="form-check-label" for="is_high_consumption_no">No</label>
                                </div>
                            </div>
                        </div>
                        <div class="text-end mt-4">
                            <button type="button" class="btn btn-primary px-5 py-3 text-uppercase fw-bold d-none" id="proceedReading">Proceed</button>
                        </div>
                    `;
                    $('#accountModalBody').html(modalContent);
                    $('#accountModal').modal('show');
                },
                error: function (xhr) {
                    console.error('Error fetching previous bill:', xhr);
                }
            });

        });

        $(document).on('input', '#present_reading', function () {
            const present = parseFloat($(this).val()) || 0;
            const previous = parseFloat($('#previous_reading').val()) || 0;
            const consumption = Math.max(present - previous, 0);
            
            $('#consumption').val(consumption);

            $('#proceedReading').removeClass('d-none');
        });

        $(document).on('click', '#present_reading', function() {
            $(this).val('');
        });

        $(document).on('click', '#proceedReading', function () {
            const presentReading = $('#present_reading').val();
            const previousReading = $('#previous_reading').val();
            const readingMonth = $('#reading_month').val();
            const is_high_consumption = $('input[name="is_high_consumption"]:checked').val();

            if (!selectedAccountNo) {
                alert('error', 'Account number is missing.');
                return;
            }

            const postData = {
                reading_month: readingMonth,
                account_no: selectedAccountNo,
                previous_reading: previousReading,
                present_reading: presentReading,
                is_high_consumption: is_high_consumption,
                isReRead: isReRead,
            };

            $.ajax({
                url: '{{ route('api.meter.reading') }}',
                type: 'POST',
                data: JSON.stringify(postData),
                contentType: 'application/json',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Authorization': 'Bearer ' + token
                },
                success: function (response) {
                    alert(response.status, response.message);
                    $('#accountModal').modal('hide');
                    if (response.redirect_url) {
                        setTimeout(() => {
                            window.open(
                                response.redirect_url,
                                'popupWindow',
                                'width=800,height=800,resizable=no,scrollbars=yes,toolbar=no,menubar=no,location=no,status=no'
                            );
                        }, 2000);
                    } else {
                        offset = 0;
                        hasMoreData = true;
                        fetchAccountData();
                    }
                },
                error: function (xhr) {
                    let errorMsg = 'An error occurred.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                    alert('error', errorMsg);
                }
            });
        });

        $(document).on('change', '#zone_no, #filter, #search_by', function () {
            const searchBy = $('#search_by').val();

            if (searchBy === 'read' || searchBy === 'unread') {
                $('.search_parameter').html(
                    `
                    <div class="col-md-12 mb-3">
                        <label for="search" class="form-label">Month</label>
                        <input type="month" name="search" id="search" class="form-control text-uppercase" placeholder="Tap to search...">
                        @error('search')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    `
                );
            } else {
                $('.search_parameter').html(`
                    <div class="col-md-12 mb-3">
                        <label for="search" class="form-label">Search</label>
                        <input type="text" name="search" id="search" class="form-control text-uppercase" placeholder="Tap to search...">
                        @error('search')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                `);
            }

            offset = 0;
            hasMoreData = true;
            fetchAccountData();
        });

        $(document).on('keyup change', '#search', function () {
            clearTimeout($.data(this, 'timer'));
            const wait = setTimeout(() => {
                offset = 0;
                hasMoreData = true;
                fetchAccountData();
            }, 400);
            $(this).data('timer', wait);
        });

        $('.concessionaire-list').on('scroll', function () {
            const $list = $(this);
            if ($list.scrollTop() + $list.innerHeight() >= $list[0].scrollHeight - 20) {
                fetchAccountData(true);
            }
        });

        checkIsReRead();            
        fetchAccountData();

        function checkIsReRead() {

            if(isReRead == 'true') {
                $.get(`{{ route('api.meter.bill', 'reference_no') }}`.replace('reference_no', reference_no), {
                    reference_no: reference_no,
                    isReRead: isReRead,
                }, function (response) {
                    selectedAccountNo = response.client.account_no;
                    const previousReading = parseFloat(response.bill.previous_reading ?? 0);
                    const presentReading = parseFloat(response.bill.present_reading ?? 0);
                    const consumption = parseFloat(response.bill.consumption ?? 0);
                    const suggestedNextMonth = response.bill.created_at;
                    const sc_expired_date = response.sc_expired_date;
                    const isHighConsumption = response.bill.isHighConsumption ? true : false;

                    $('#accountModal .modal-title').html('Proceed Re-Reading');

                    let modalContent = `
                        <p class="mb-1"><strong class="text-uppercase">Account No:</strong> ${response.client.account_no}</p>
                        <p class="mb-1"><strong class="text-uppercase">Name:</strong> ${response.client.name ?? 'N/A'}</p>
                        <p class="mb-1"><strong class="text-uppercase">Address:</strong> ${response.client.address ?? 'N/A'}</p>
                        `
                        if(sc_expired_date != null) {
                            modalContent += `<div class="text-uppercase fw-bold mt-3  text-center py-2 px-3 alert alert-warning">Senior citizen discount will be expired on ${sc_expired_date}</div`
                        }
                    modalContent+=`
                        <hr>
                        <div class="row mt-3">
                            @if(env('IS_TEST_READING')) 
                                <div class="col-md-12 mb-3">
                                    <label for="reading_month" class="form-label">Reading Month</label>
                                    <input type="date" class="form-control h-extend" id="reading_month" name="reading_month" value="${suggestedNextMonth}" placeholder="########">
                                </div>
                            @endif
                            <div class="col-md-12 mb-3">
                                <label for="present_reading" class="form-label">Present Reading</label>
                                <input type="number" class="form-control h-extend" id="present_reading" value="${presentReading}" placeholder="########">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="previous_reading" class="form-label">Previous Reading</label>
                                <input type="text" class="form-control restricted h-extend" id="previous_reading" value="${previousReading}" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="consumption" class="form-label">Consumption</label>
                                <input type="text" class="form-control restricted h-extend" id="consumption" value="${consumption}" readonly>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label d-block">Mark as High Consumption</label>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="is_high_consumption" id="is_high_consumption_yes" value="yes">
                                    <label class="form-check-label" for="is_high_consumption_yes">Yes</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="is_high_consumption" id="is_high_consumption_no" value="no" checked>
                                    <label class="form-check-label" for="is_high_consumption_no">No</label>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between text-end mt-4">
                            <a href="{{ route('reading.index') }}" class="btn btn-secondary px-5 py-3 text-uppercase fw-bold">Cancel</a>
                            <button type="button" class="btn btn-primary px-5 py-3 text-uppercase fw-bold" id="proceedReading">Proceed</button>
                        </div>
                    `;
                    $('#accountModalBody').html(modalContent);
                    $('.btn-close').remove();
                    const modal = new bootstrap.Modal(document.getElementById('accountModal'), {
                        backdrop: 'static',
                        keyboard: false
                    });

                   modal.show();

                    if (isHighConsumption) {
                        $('input[name="is_high_consumption"][value="yes"]').prop('checked', true);
                        $('input[name="is_high_consumption"][value="no"]').prop('checked', false);
                    } else {
                        $('input[name="is_high_consumption"][value="no"]').prop('checked', true);
                        $('input[name="is_high_consumption"][value="yes"]').prop('checked', false);
                    }
                });
            }

        }

        function fetchAccountData(append = false) {
            if (isLoading || !hasMoreData) return;
            isLoading = true;

            const zone = $('#zone_no').val();
            const filter = $('#filter').val();
            const searchBy = $('#search_by').val();
            const search = $('#search').val();

            $.ajax({
                url: '{{ route('api.meter.search') }}',
                method: 'GET',
                data: {
                    zone,
                    filter,
                    search_by: searchBy,
                    search,
                    offset,
                    limit
                },
                headers: {
                    Authorization: 'Bearer ' + token
                },
                success: function (data) {
                    isLoading = false;

                    if (!append) {
                        $('.concessionaire-list').empty();
                        offset = 0;
                        hasMoreData = true;
                    }

                    if (!data.length) {
                        if (!append) {
                            $('.concessionaire-list').html(`
                                <div class="alert alert-danger text-uppercase text-center shadow" role="alert">
                                    No records found.
                                </div>
                            `);
                            $('.concessionaire-result').html(`
                                <div class="text-uppercase fw-bold text-muted fst-italic mb-2">
                                    Accounts Found: 0
                                </div>
                            `);
                        }
                        hasMoreData = false;
                        return;
                    }

                    if (!append) {
                        $('.concessionaire-result').html(`
                            <div class="text-uppercase fw-bold text-muted fst-italic mb-2" data-count="${data.length}">
                                Accounts Found: ${data.length}
                            </div>
                        `);
                    } else {
                        const $resultDiv = $('.concessionaire-result > div');
                        const currentCount = parseInt($resultDiv.data('count') || 0);
                        const newCount = currentCount + data.length;
                        $resultDiv.data('count', newCount);
                        $resultDiv.html(`Accounts Found: ${newCount}`);
                    }

                    data.forEach((account, index) => {
                        const status = account.status;
                        const isActive = status === 'AB';

                        const cardStyle = `
                            background-color: ${isActive ? '#fff' : '#dc3545'};
                            cursor: pointer;
                        `;

                        const textColor = isActive ? '' : 'color: #fff;';
                        
                        const dot = isActive 
                            ? `<div style="width: 12px; height: 12px; border-radius: 50%; position: absolute; top: 18px; right: 25px; background-color: #28a745;"></div>` 
                            : '';

                        const html = `
                            <div class="card shadow mb-3 account-card" 
                                data-account-no="${account.account_no}" 
                                data-index="${offset + index}" 
                                style="${cardStyle}" 
                                data-account='${JSON.stringify(account)}'>
                                <div class="card-body" style="${textColor}">
                                    ${dot}
                                    <h5 class="card-title mb-0 fw-normal">Account No: ${account.account_no}</h5>
                                    <hr class="my-2 mb-2">
                                    <h5 class="fw-normal">Meter No: ${account.meter_serial_no}</h5>
                                    <h4>${account.user ? account.user.name : 'N/A'}</h4>
                                    <h5 class="fw-normal text-capitalize">${account.address ?? 'N/A'}</h5>
                                </div>
                            </div>
                        `;

                        $('.concessionaire-list').append(html);
                    });

                    offset += data.length;

                    if (data.length < limit) {
                        hasMoreData = false;
                    }
                },
                error: function (jqXHR, textStatus, errorThrown) {
                    isLoading = false;
                    console.error('Error fetching data:', textStatus, errorThrown);
                }
            });
        }


    });
</script>
@endsection
