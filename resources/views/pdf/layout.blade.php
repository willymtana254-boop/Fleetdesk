<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 28px 32px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #0f172a; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; }
        .band { background: #0f172a; color: #fff; padding: 14px 16px; }
        .band .name { font-size: 18px; font-weight: bold; }
        .band .sub { color: #cbd5e1; font-size: 10px; margin-top: 3px; }
        .band .doc { text-align: right; }
        .band .doc .title { font-size: 16px; font-weight: bold; color: #fbbf24; letter-spacing: 1px; }
        .accent { height: 5px; background: #f59e0b; }
        h3 { margin: 18px 0 6px; font-size: 10px; letter-spacing: 1px; text-transform: uppercase; color: #64748b; }
        .box { border: 1px solid #cbd5e1; }
        .box td { padding: 7px 9px; border-bottom: 1px solid #e2e8f0; }
        .box tr:last-child td { border-bottom: 0; }
        .label { color: #64748b; font-size: 9px; text-transform: uppercase; letter-spacing: .5px; }
        .val { font-weight: bold; font-size: 12px; }
        .right { text-align: right; }
        .mono { font-family: 'DejaVu Sans Mono', monospace; }
        .total td { background: #fef3c7; font-weight: bold; font-size: 13px; }
        .sig { height: 52px; border-bottom: 1px solid #0f172a; }
        .foot { margin-top: 18px; font-size: 9px; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 8px; }
    </style>
</head>
<body>
<div class="band">
    <table>
        <tr>
            <td>
                <div class="name">{{ $company['name'] }}</div>
                <div class="sub">
                    {{ $company['address'] }}
                    @if($company['phone']) · {{ $company['phone'] }} @endif
                    @if($company['email']) · {{ $company['email'] }} @endif
                </div>
            </td>
            <td class="doc">
                <div class="title">@yield('doc_title')</div>
                <div class="sub">@yield('doc_no')</div>
            </td>
        </tr>
    </table>
</div>
<div class="accent"></div>

@yield('content')

<div class="foot">
    @if($company['paybill'])
        Pay by M-Pesa Paybill <strong>{{ $company['paybill'] }}</strong>, account number <strong>{{ $trip->trip_code }}</strong>.
    @else
        Pay by M-Pesa using <strong>{{ $trip->trip_code }}</strong> as the account number.
    @endif
    Generated {{ now('Africa/Nairobi')->format('d M Y H:i') }} (EAT).
</div>
</body>
</html>
