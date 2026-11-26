<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1a202c; }
        h2 { margin: 0 0 2px 0; font-size: 16px; }
        h3 { margin: 16px 0 6px 0; font-size: 12px; }
        .sub { color: #718096; font-size: 9px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e0; padding: 4px 6px; text-align: left; }
        th { background-color: #1e3a5f; color: #fff; font-size: 9px; }
        .r { text-align: right; }
        .c { text-align: center; }
        .total td { font-weight: bold; background-color: #edf2f7; }
        .chip td { border: 1px solid #e2e8f0; background-color: #f7fafc; width: 25%; }
        .chip .lbl { color: #718096; font-size: 8px; }
        .chip .val { font-size: 12px; font-weight: bold; }
        .legend { font-size: 8px; color: #718096; margin-top: 4px; }
        .ok { color: #38a169; font-weight: bold; }
        .warn { color: #b45309; font-weight: bold; }
        .bad { color: #e53e3e; font-weight: bold; }
    </style>
</head>
<body>

@php
    $rp = fn ($v) => 'Rp ' . number_format($v, 0, ',', '.');

    $totals = [];
    foreach ($r['teks'] as $i => $t) {
        $totals[$i] = $r['sudah'][$i] + $r['belum'][$i] + $r['jatuh'][$i];
    }
    $max = max($totals) ?: 1;

    $segments = [['sudah', '#38a169'], ['belum', '#d69e2e'], ['jatuh', '#e53e3e']];
@endphp

    <h2>Laporan {{ $r['nama'] }}</h2>
    <div class="sub">
        Periode {{ $r['periode'] }} &middot; Dicetak {{ now()->translatedFormat('d F Y, H:i') }} WIB
    </div>

    <table class="chip">
        <tr>
            <td><div class="lbl">Total nominal</div><div class="val">{{ $rp($r['ringkasan']['total']) }}</div></td>
            <td><div class="lbl">Jumlah tayangan</div><div class="val">{{ $r['ringkasan']['jumlah'] }}</div></td>
            <td><div class="lbl">Sudah dibayar</div><div class="val ok">{{ $rp($r['ringkasan']['sudah']) }}</div></td>
            <td><div class="lbl">Belum dibayar (termasuk jatuh tempo)</div><div class="val warn">{{ $rp($r['ringkasan']['belum']) }}</div></td>
        </tr>
    </table>

    <h3>Ringkasan per Bulan</h3>
    <table>
        <thead>
            <tr>
                <th style="width: 10%;">Bulan</th>
                <th class="c" style="width: 8%;">Tayangan</th>
                <th class="r" style="width: 13%;">Sudah Dibayar</th>
                <th class="r" style="width: 13%;">Belum Dibayar</th>
                <th class="r" style="width: 13%;">Jatuh Tempo</th>
                <th class="r" style="width: 13%;">Total</th>
                <th style="width: 30%;">Grafik</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($r['teks'] as $i => $bulan)
                <tr>
                    <td>{{ $bulan }}</td>
                    <td class="c">{{ $r['jumlah'][$i] }}</td>
                    <td class="r">{{ $rp($r['sudah'][$i]) }}</td>
                    <td class="r">{{ $rp($r['belum'][$i]) }}</td>
                    <td class="r">{{ $rp($r['jatuh'][$i]) }}</td>
                    <td class="r"><strong>{{ $rp($totals[$i]) }}</strong></td>
                    <td>
                        @if ($totals[$i] > 0)
                            @php $w = max(round($totals[$i] / $max * 100), 2); @endphp
                            <table style="width: {{ $w }}%; border-collapse: collapse;">
                                <tr>
                                    @foreach ($segments as [$key, $color])
                                        @if ($r[$key][$i] > 0)
                                            <td style="width: {{ round($r[$key][$i] / $totals[$i] * 100, 2) }}%; background-color: {{ $color }}; height: 11px; padding: 0; border: 0;"></td>
                                        @endif
                                    @endforeach
                                </tr>
                            </table>
                        @endif
                    </td>
                </tr>
            @endforeach

            <tr class="total">
                <td>TOTAL</td>
                <td class="c">{{ array_sum($r['jumlah']) }}</td>
                <td class="r">{{ $rp(array_sum($r['sudah'])) }}</td>
                <td class="r">{{ $rp(array_sum($r['belum'])) }}</td>
                <td class="r">{{ $rp(array_sum($r['jatuh'])) }}</td>
                <td class="r">{{ $rp($r['ringkasan']['total']) }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>
    <div class="legend">
        <span style="color: #38a169;">&#9632;</span> Sudah dibayar &nbsp;
        <span style="color: #d69e2e;">&#9632;</span> Belum dibayar &nbsp;
        <span style="color: #e53e3e;">&#9632;</span> Jatuh tempo
    </div>

    <h3>Rincian Tayangan ({{ $r['detail']->count() }})</h3>

    @if ($r['detail']->isEmpty())
        <p>Tidak ada data pada periode ini.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>No Invoice</th>
                    @if (!$r['company_id'])<th>Perusahaan</th>@endif
                    <th>Media</th>
                    <th>Judul</th>
                    <th>Tayang</th>
                    <th>Kwitansi</th>
                    <th>Tenggat</th>
                    <th>Dibayar</th>
                    <th class="r">Nominal</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($r['detail'] as $item)
                    <tr>
                        <td>{{ $item->no_invoice }}</td>
                        @if (!$r['company_id'])<td>{{ $item->company->nama_perusahaan ?? '-' }}</td>@endif
                        <td>{{ $item->media->nama_media ?? '-' }}</td>
                        <td>{{ $item->judul }}</td>
                        <td>{{ $item->waktu_tayang?->format('d/m/Y') }}</td>
                        <td>{{ $item->tanggal_kwitansi?->format('d/m/Y') }}</td>
                        <td>{{ $item->tanggal_jatuh_tempo?->format('d/m/Y') ?? '-' }}</td>
                        <td>{{ $item->tanggal_dibayar?->format('d/m/Y') ?? '-' }}</td>
                        <td class="r">{{ $rp($item->nominal) }}</td>
                        <td>
                            @if ($item->status === 'sudah_dibayar')
                                <span class="ok">Sudah Dibayar</span>
                            @elseif ($item->status === 'jatuh_tempo')
                                <span class="bad">Jatuh Tempo</span>
                            @else
                                <span class="warn">Belum Dibayar</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

</body>
</html>