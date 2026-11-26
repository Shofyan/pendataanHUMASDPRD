@php
    $laporanCompanies = \App\Models\Company::whereIn('id', \App\Models\Advertorial::select('company_id'))
        ->orderBy('nama_perusahaan')
        ->get(['id', 'nama_perusahaan']);
@endphp

<style>
    .cr-controls { display: flex; gap: .5rem; align-items: center; }
    .cr-controls select { min-width: 190px; }
    .cr-chips { display: flex; flex-wrap: wrap; gap: .5rem; margin-bottom: .75rem; }
    .cr-chip { background: var(--surface-2); border-radius: 12px; padding: .35rem .8rem; font-size: .76rem; color: var(--muted); }
    .cr-chip strong { display: block; color: var(--text); font-size: .95rem; line-height: 1.3; }
    .cr-box { position: relative; height: 230px; transition: opacity .2s; }

    .cr-menu { border: 0; background: var(--card-bg); border-radius: 14px; box-shadow: 0 12px 32px rgba(0,0,0,.25); padding: .4rem; min-width: 210px; }
    .cr-menu .dropdown-item { border-radius: 10px; color: var(--text); font-size: .88rem; padding: .5rem .75rem; }
    .cr-menu .dropdown-item:hover { background: var(--surface-2); color: var(--text); }
    .cr-menu .dropdown-item.disabled { opacity: .45; }

    @media (max-width: 575.98px) {
        .cr-controls { width: 100%; flex-direction: column; align-items: stretch; }
        .cr-controls select { min-width: 0; width: 100%; }
        .cr-controls .dropdown .btn { width: 100%; }
        .cr-box { height: 210px; }
        .cr-chip { flex: 1 1 calc(50% - .5rem); }
    }
</style>

<div class="card-custom mb-3" id="companyReport">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div>
            <h6 class="fw-bold mb-0">Laporan per Perusahaan</h6>
            <small class="text-muted" id="crPeriode">Nominal per bulan &middot; klik batang untuk lihat datanya</small>
        </div>

        <div class="cr-controls">
            <select id="crCompany" class="form-select form-select-sm" aria-label="Pilih perusahaan">
                <option value="all">Semua perusahaan</option>
                @foreach ($laporanCompanies as $c)
                    <option value="{{ $c->id }}">{{ $c->nama_perusahaan }}</option>
                @endforeach
            </select>

            <select id="crRange" class="form-select form-select-sm" aria-label="Pilih rentang">
                <option value="12m">12 bulan terakhir</option>
                <option value="this_year">Tahun ini</option>
                <option value="last_year">Tahun lalu</option>
            </select>

            <div class="dropdown">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-download"></i> Unduh
                </button>
                <div class="dropdown-menu dropdown-menu-end cr-menu">
                    <a class="dropdown-item" id="crPdf" href="#"><i class="bi bi-file-earmark-pdf text-danger"></i> Laporan PDF</a>
                    <a class="dropdown-item" id="crExcel" href="#"><i class="bi bi-file-earmark-excel text-success"></i> Laporan Excel</a>
                    <button type="button" class="dropdown-item" id="crPng"><i class="bi bi-image text-primary"></i> Gambar grafik (PNG)</button>
                </div>
            </div>
        </div>
    </div>

    <div class="cr-chips">
        <div class="cr-chip">Total nominal<strong id="crTotal">-</strong></div>
        <div class="cr-chip">Jumlah tayangan<strong id="crJumlah">-</strong></div>
        <div class="cr-chip">Sudah dibayar<strong id="crSudah" class="text-success">-</strong></div>
        <div class="cr-chip">Belum dibayar<strong id="crBelum" style="color: var(--warn-text);">-</strong></div>
    </div>

    <div class="cr-box"><canvas id="crChart" style="cursor: pointer;"></canvas></div>

    <div id="crEmpty" class="text-center text-muted py-4 d-none">
        <i class="bi bi-bar-chart" style="font-size: 2rem;"></i>
        <div class="mt-1">Belum ada data untuk pilihan ini.</div>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        const urlReport = "{{ route('dashboard.company-report') }}";
        const urlPdf = "{{ route('dashboard.company-report.pdf') }}";
        const urlExcel = "{{ route('dashboard.company-report.excel') }}";
        const urlData = "{{ route('advertorials.index') }}";

        const selCompany = document.getElementById('crCompany');
        const selRange = document.getElementById('crRange');
        const canvas = document.getElementById('crChart');
        const box = canvas.closest('.cr-box');
        const emptyEl = document.getElementById('crEmpty');
        const linkPdf = document.getElementById('crPdf');
        const linkExcel = document.getElementById('crExcel');
        const btnPng = document.getElementById('crPng');

        let chart = null, lastData = null, token = 0;

        const css = (n) => getComputedStyle(document.documentElement).getPropertyValue(n).trim();
        const rp = (v) => 'Rp ' + Math.round(v).toLocaleString('id-ID');
        const rpShort = (v) => 'Rp ' + (v / 1000000).toFixed(1) + 'jt';
        const setText = (id, v) => { document.getElementById(id).textContent = v; };

        function query() {
            return new URLSearchParams({ company_id: selCompany.value, rentang: selRange.value }).toString();
        }

        // Tautan unduhan selalu mengikuti perusahaan dan rentang yang dipilih
        function updateLinks() {
            linkPdf.href = urlPdf + '?' + query();
            linkExcel.href = urlExcel + '?' + query();
        }

        function render(d) {
            if (chart) { chart.destroy(); chart = null; }

            setText('crPeriode', d.nama + ' · ' + d.periode);
            setText('crTotal', rp(d.ringkasan.total));
            setText('crJumlah', d.ringkasan.jumlah + ' tayangan');
            setText('crSudah', rp(d.ringkasan.sudah));
            setText('crBelum', rp(d.ringkasan.belum));

            const kosong = d.ringkasan.jumlah === 0;
            box.classList.toggle('d-none', kosong);
            emptyEl.classList.toggle('d-none', !kosong);
            [linkPdf, linkExcel, btnPng].forEach(function (el) { el.classList.toggle('disabled', kosong); });
            if (kosong) return;

            const muted = css('--muted');
            const grid = css('--line-soft');

            chart = new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: d.labels,
                    datasets: [
                        { label: 'Sudah Dibayar', data: d.sudah, backgroundColor: '#38a169', borderRadius: 4, maxBarThickness: 34 },
                        { label: 'Belum Dibayar', data: d.belum, backgroundColor: '#d69e2e', borderRadius: 4, maxBarThickness: 34 },
                        { label: 'Jatuh Tempo', data: d.jatuh, backgroundColor: '#e53e3e', borderRadius: 4, maxBarThickness: 34 }
                    ]
                },
                options: {
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true, color: muted, font: { size: 11 } } },
                        tooltip: {
                            callbacks: {
                                title: (items) => Array.isArray(items[0].label) ? items[0].label.join(' ') : items[0].label,
                                label: (ctx) => ctx.dataset.label + ': ' + rp(ctx.parsed.y),
                                footer: (items) => {
                                    const i = items[0].dataIndex;
                                    const sum = d.sudah[i] + d.belum[i] + d.jatuh[i];
                                    return 'Total ' + rp(sum) + ' · ' + d.jumlah[i] + ' tayangan';
                                }
                            }
                        }
                    },
                    scales: {
                        x: { stacked: true, grid: { display: false }, ticks: { color: muted, font: { size: 11 } } },
                        y: { stacked: true, beginAtZero: true, grid: { color: grid }, ticks: { color: muted, callback: rpShort } }
                    },
                    onClick: (evt, elements) => {
                        if (!elements.length) return;
                        const r = d.ranges[elements[0].index];
                        const p = new URLSearchParams({ dari_tanggal: r.dari, sampai_tanggal: r.sampai });
                        if (d.company_id) p.set('company_id', d.company_id);
                        window.location.href = urlData + '?' + p.toString();
                    }
                }
            });
        }

        async function load() {
            const my = ++token;
            box.style.opacity = .4;

            try {
                const res = await fetch(urlReport + '?' + query(), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });

                if (!res.ok) throw new Error('gagal');
                const d = await res.json();
                if (my !== token) return;

                lastData = d;
                render(d);
            } catch (e) {
                if (my === token) {
                    setText('crPeriode', 'Gagal memuat laporan. Muat ulang halaman.');
                }
            } finally {
                if (my === token) box.style.opacity = 1;
            }
        }

        // Unduh grafik sebagai gambar (latar mengikuti tema yang sedang aktif)
        btnPng.addEventListener('click', function () {
            if (!chart) {
                showToast('error', 'Belum ada grafik untuk diunduh.');
                return;
            }

            const out = document.createElement('canvas');
            out.width = canvas.width;
            out.height = canvas.height;

            const ctx = out.getContext('2d');
            ctx.fillStyle = css('--card-bg') || '#ffffff';
            ctx.fillRect(0, 0, out.width, out.height);
            ctx.drawImage(canvas, 0, 0);

            const slug = (lastData ? lastData.nama : 'perusahaan').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
            const a = document.createElement('a');
            a.href = out.toDataURL('image/png', 1.0);
            a.download = 'grafik-' + slug + '.png';
            a.click();
        });

        selCompany.addEventListener('change', function () { updateLinks(); load(); });
        selRange.addEventListener('change', function () { updateLinks(); load(); });
        document.addEventListener('themechange', function () { if (lastData) render(lastData); });

        updateLinks();

        // Tunggu semua skrip (termasuk Chart.js) selesai dimuat
        window.addEventListener('load', load);
    })();
</script>
@endpush