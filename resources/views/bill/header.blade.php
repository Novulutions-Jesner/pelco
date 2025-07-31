<div style="text-align: center; margin-top: 18px; margin-bottom: 10px; padding-bottom: 10px; display: flex; justify-content: center; align-items: center; gap: 15px;">
    @php
        $logoPath = public_path('images/client.png');

        $base64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
    @endphp
    @if($solo) 
        <div>
            <img src="{{ asset('images/client.png')}}"
                style="width: 90px; margin: 0 auto 10px auto" 
                alt="logo" class="web-logo">
        </div>
    @else
        <div>
            <img src="{{ asset('images/client.png')}}" 
                alt="logo" class="web-logo">
            <img src="{{ $base64 }}" alt="logo" class="print-logo">
        </div>
    @endif
    <div style="width: fit-content;">
        <p style="font-size: 11px; text-transform: uppercase; margin: 0; font-weight: 600">Republic of the Philippines</p>
        <p style="font-size: 15px; text-transform: uppercase; margin: 0; text-transform: uppercase; font-weight: 600">{{ $info['company_client'] }}</p>
        <p style="font-size: 12px; text-transform: uppercase; margin: 3px 0 0 0;">{{$info['address']}}</p>
        <p style="font-size: 12px; text-transform: uppercase; margin: 0;">{{$info['tel_no']}}</p>
        <p style="font-size: 12px; text-transform: uppercase; margin: 0;">{{$info['phone_no']}}</p>
        <p style="font-size: 12px; text-transform: uppercase; margin: 0;">{{$info['tin_no']}}</p>
    </div>
</div> 