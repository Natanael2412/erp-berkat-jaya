<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $docTitle ?? 'Laporan Keuangan' }} - ERP Berkat Jaya</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; margin: 0; padding: 14px; }
        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 14px; }
        .brand { font-size: 15px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; color: #0f172a; }
        .title { font-size: 12px; font-weight: bold; margin-top: 3px; color: #334155; }
        .subtitle { font-size: 9px; color: #64748b; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th { background: #f1f5f9; color: #334155; font-size: 9px; text-transform: uppercase; text-align: left; padding: 6px; border-bottom: 1px solid #cbd5e1; }
        td { padding: 5px 6px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        .num { text-align: right; font-family: DejaVu Sans Mono, monospace; white-space: nowrap; }
        .bold { font-weight: bold; }
        .section { font-weight: bold; background: #f8fafc; color: #0f172a; text-transform: uppercase; font-size: 9px; }
        .total-row td { background: #f1f5f9; font-weight: bold; border-top: 1.5px solid #64748b; border-bottom: 1.5px solid #64748b; }
        .grand-row td { background: #e6fffa; font-weight: bold; font-size: 11px; border-top: 2px solid #0d9488; border-bottom: 2px solid #0d9488; }
        .badge-ok { display: inline-block; padding: 4px 10px; background: #dcfce7; color: #166534; font-weight: bold; border-radius: 4px; font-size: 9px; }
        .badge-err { display: inline-block; padding: 4px 10px; background: #fee2e2; color: #991b1b; font-weight: bold; border-radius: 4px; font-size: 9px; }
        .footer { margin-top: 16px; font-size: 8px; color: #64748b; text-align: right; border-top: 1px solid #e2e8f0; padding-top: 5px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">{{ config('store.name', 'Toko Listrik Berkat Jaya') }}</div>
        <div class="title">{{ $docTitle ?? 'Laporan Keuangan' }}</div>
        @if (! empty($docSubtitle))
            <div class="subtitle">{{ $docSubtitle }}</div>
        @endif
    </div>

    @yield('content')

    <div class="footer">
        Dicetak dari Berkat Jaya ERP pada {{ now()->format('d/m/Y H:i') }} · Berbasis SAK EMKM
    </div>
</body>
</html>

