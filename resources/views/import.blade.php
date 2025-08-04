@extends('layouts.app')

@section('content')
    <main class="main">
        <div class="responsive-wrapper">
            <div class="main-header d-flex justify-content-between">
                <div>
                    <h1>Import Files</h1>
                </div>
            </div>
            <div class="inner-content mt-5 pb-5">
                 <div class="reminder blinking d-none pb-4">
                    <div class="alert alert-primary text-uppercase fw-bold text-center pb-3">Please avoid refreshing or leaving the page while uploading to prevent errors.</div>
                </div>      
                <form method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label for="file" class="form-label">CSV or Excel File</label>
                            <input type="file" class="form-control @error('file') is-invalid @enderror" id="file" name="file">
                        </div> 
                        <div class="col-12 mt-3 text-muted">
                            <small class="text-uppercase fw-bold">What can you import?</small>
                            <ul class="mt-2 text-uppercase fw-bold" style="font-size: 12px;">
                                <li>Client Informations</li>
                                <li>Admin Accounts</li>
                                <li>Technician Accounts</li>
                                <li>Concessionaires Informations</li>
                                <li>Advances</li>
                                <li>Outstanding Balance</li>
                                <li>Senior Citizen Discounts</li>
                                <li>Rates / Rate Codes</li>
                                <li>Status Codes</li>
                                <li>Zones</li>
                                <li>Settings</li>
                            </ul>
                        </div>
                        <div class="warning">

                        </div>
                    </div>
                    <div class="d-flex justify-content-end my-5">
                        <button type="submit" class="btn-upload btn btn-primary px-5 py-3 text-uppercase fw-bold">Submit</button>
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
                    alert(alertData.status, alertData.message);
                }, 100);
            @endif

                
            $("form").on("submit", function (e) {
                e.preventDefault();
                const $form = $(this);
                const formData = new FormData(this);

                showLoader($form);

                $(".warning").html("");
                axios.post("{{ route(Route::currentRouteName()) }}", formData, {
                    headers: {
                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute("content"),
                        "Content-Type": "multipart/form-data"
                    }
                })
                .then(response => {
                    const res = response.data;
                    const messages = res.messages || [];
                    let displayHTML = "";
                    let delay = 0;
                    messages.forEach(({ sheet, status, message, errors = [] }) => {
                        setTimeout(() => {
                            alert(status, `${message}`);
                        }, delay);
                        delay += 800;
                        const borderColor = status === 'success' ? 'success' : (status === 'warning' ? 'warning' : 'danger');
                        const textColor = status === 'success' ? 'text-success' : (status === 'warning' ? 'text-warning' : 'text-danger');
                        displayHTML += `
                            <hr class="mb-4">
                            <div class="card shadow p-3 rounded mb-3 border-start border-2 border-${borderColor}">
                                <div class="card-body">
                                    <h6 class="fw-bold text-uppercase mb-2 ${textColor}">${sheet}</h6>
                                    <p class="text-muted text-uppercase fw-bold">${message}</p>
                                    ${errors.length ? `
                                        <div style="max-height: 200px; overflow-y: auto">
                                            <ul class="list-unstyled small ${textColor}">
                                                ${errors.map(err => `<li>${err}</li>`).join('')}
                                            </ul>
                                        </div>` : ''
                                    }
                                </div>
                            </div>
                        `;
                    });
                    if (displayHTML) {
                        $(".warning").html(displayHTML);
                    }
                })
                .catch(() => {
                    alert("error", "Something went wrong while uploading.");
                })
                .finally(() => {
                    hideLoader($form);
                });
            });

            function showLoader($form) {
                $form.find('input[type="file"]').prop('disabled', true).attr('aria-disabled', 'true').val('');
                $('.reminder').removeClass('d-none');
                const $submitBtns = $form.find('button[type="submit"], input[type="submit"]');
                $submitBtns.each(function () {
                    const $btn = $(this);
                    const label = $btn.is('button') ? $btn.html() : $btn.val();
                    $btn.data('original-label', label);
                    if ($btn.is('button')) { 
                        $btn.html('Uploading... <i class="bx bx-loader-alt bx-spin"></i>'); 
                    } else { 
                        $btn.val('Uploading...'); 
                    }
                    $btn.prop('disabled', true).attr({ 'aria-disabled': 'true', 'aria-busy': 'true' });
                });
            }

            function hideLoader($form) {
                $('.reminder').addClass('d-none');
                $form.find('input[type="file"]').prop('disabled', false).removeAttr('aria-disabled').val('');
                const $submitBtns = $form.find('button[type="submit"], input[type="submit"]');
                $submitBtns.each(function () {
                    const $btn = $(this);
                    const original = $btn.data('original-label');
                    if ($btn.is('button')) { 
                        $btn.html(original); 
                    } else { 
                        $btn.val(original); 
                    }
                    $btn.prop('disabled', false).removeAttr('aria-disabled').removeAttr('aria-busy');
                });
            }



        });
    </script>
@endsection

