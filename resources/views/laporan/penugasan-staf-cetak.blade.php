<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $pagetitle }}</title>
    <style>
        body{font-family:Arial, sans-serif;font-size:12px;color:#111827;margin:24px;}
        h1{font-size:20px;margin:0 0 4px 0;}
        .muted{color:#6b7280;}
        .summary{display:flex;gap:10px;margin:16px 0;}
        .box{border:1px solid #d1d5db;border-radius:8px;padding:10px;min-width:130px;}
        .box strong{font-size:18px;display:block;}
        table{width:100%;border-collapse:collapse;margin-top:12px;}
        th,td{border:1px solid #d1d5db;padding:7px;vertical-align:top;}
        th{background:#f3f4f6;text-align:left;}
        @media print{.no-print{display:none;} body{margin:12mm;}}
    </style>
</head>
<body>
    <button class="no-print" onclick="window.print()" style="float:right;padding:8px 14px;">Cetak / Simpan PDF</button>
    <h1>Laporan Penugasan Staf</h1>
    <div class="muted">Periode: {{ $periode }} | Dicetak: {{ date('d-m-Y H:i') }}</div>

    <div class="summary">
        <div class="box"><span>Total</span><strong>{{ number_format($stat->total ?? 0,0,',','.') }}</strong></div>
        <div class="box"><span>Aktif</span><strong>{{ number_format($stat->aktif ?? 0,0,',','.') }}</strong></div>
        <div class="box"><span>Menunggu Verifikasi</span><strong>{{ number_format($stat->menunggu ?? 0,0,',','.') }}</strong></div>
        <div class="box"><span>Selesai</span><strong>{{ number_format($stat->selesai ?? 0,0,',','.') }}</strong></div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:35px;">No</th>
                <th>Nomor Surat</th>
                <th>Tanggal</th>
                <th>Uraian</th>
                <th>Staf</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($data as $i => $row)
            <tr>
                <td>{{ $i+1 }}</td>
                <td>{{ $row->nomor_surat }}</td>
                <td>{{ tanggal_indonesia($row->tanggal_surat ?? null, true) }}</td>
                <td>{{ $row->uraian }}</td>
                <td>{{ $row->nama_pegawai_delegasi ?: '-' }}</td>
                <td>{{ $row->status_tugas ?: '-' }}</td>
            </tr>
            @empty
            <tr><td colspan="6" style="text-align:center;">Belum ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
