<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Smart Room Monitor</title>

    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@500;700&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        :root {
            --ink: #1d2733;
            --paper: #f2f4f0;
            --card: #ffffff;
            --line: #dde2da;
            --muted: #66717e;
            --green: #2fa866;
            --yellow: #e6a113;
            --red: #d8453d;
        }
        body { background: var(--paper); color: var(--ink); font-family: 'Public Sans', system-ui, sans-serif; }
        h1, h2, h3, .display-num { font-family: 'Bricolage Grotesque', 'Public Sans', sans-serif; }
        .panel { background: var(--card); border: 1px solid var(--line); border-radius: 14px; padding: 1.25rem; height: 100%; }
        .panel h2 { font-size: 1rem; font-weight: 700; margin-bottom: .75rem; }
        .muted { color: var(--muted); }

        /* Perangkat virtual: tiga lampu yang meniru LED di alat */
        .device { background: var(--ink); color: #eef1ec; border-radius: 22px; padding: 1.5rem; height: 100%; }
        .device .temp { font-size: clamp(3.5rem, 9vw, 5.5rem); font-weight: 700; line-height: 1; letter-spacing: -.03em; }
        .device .temp small { font-size: 1.5rem; font-weight: 500; opacity: .6; margin-left: .2rem; }
        .lamps { display: flex; gap: 1rem; margin: 1.25rem 0 .5rem; }
        .lamp { width: 44px; height: 44px; border-radius: 50%; background: var(--c); opacity: .16; transition: opacity .4s, box-shadow .4s; }
        .lamp.on { opacity: 1; box-shadow: 0 0 0 5px color-mix(in srgb, var(--c) 28%, transparent), 0 0 28px var(--c); }
        .lamp.green { --c: var(--green); } .lamp.yellow { --c: var(--yellow); } .lamp.red { --c: var(--red); }

        .stat-value { font-family: 'Bricolage Grotesque', sans-serif; font-size: 1.9rem; font-weight: 700; line-height: 1.15; }
        .pill { display: inline-block; padding: .2rem .7rem; border-radius: 999px; font-size: .85rem; font-weight: 600; background: #e6e9e3; color: var(--ink); }
        .pill.Nyaman, .pill.Hijau { background: #d8f0e2; color: #17653b; }
        .pill.Hangat, .pill.Kuning { background: #fbebc4; color: #7a5200; }
        .pill.Panas, .pill.Merah { background: #f9d9d6; color: #8e2620; }
        .status-dot { width: 10px; height: 10px; border-radius: 50%; display: inline-block; background: #aab1ab; margin-right: .4rem; }
        .status-dot.online { background: var(--green); }
        .chart-box { position: relative; height: 300px; }
        .table > :not(caption) > * > * { padding: .55rem .6rem; }
        @media (prefers-reduced-motion: reduce) { .lamp { transition: none; } }
    </style>
</head>
<body>
<div class="container-xl py-4">

    <header class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h1 class="h3 mb-0">Smart Room Monitor</h1>
            <div class="muted small">Suhu, kelembapan, dan keberadaan orang di ruangan</div>
        </div>
        <div class="text-end small">
            <div><span id="dotOnline" class="status-dot"></span><span id="txtOnline">Menghubungkan…</span></div>
            <div class="muted">Data terakhir: <span id="lastTime">–</span></div>
        </div>
    </header>

    <div id="errorBox" class="alert alert-danger py-2 d-none"></div>

    <div class="row g-3 mb-3">
        <!-- Perangkat virtual -->
        <div class="col-lg-5">
            <div class="device">
                <div class="small opacity-75">Suhu ruangan</div>
                <div class="temp"><span id="valTemp">--</span><small>°C</small></div>
                <div class="lamps" role="img" aria-label="Lampu indikator virtual">
                    <div class="lamp green" id="lampHijau"></div>
                    <div class="lamp yellow" id="lampKuning"></div>
                    <div class="lamp red" id="lampMerah"></div>
                </div>
                <div class="small opacity-75">Lampu di alat: <strong id="txtLed">–</strong></div>
            </div>
        </div>

        <!-- Kartu status -->
        <div class="col-lg-7">
            <div class="row g-3 h-100">
                <div class="col-sm-6">
                    <div class="panel">
                        <div class="muted small">Kelembapan</div>
                        <div class="stat-value"><span id="valHum">--</span>%</div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="panel">
                        <div class="muted small">Status ruangan</div>
                        <div class="stat-value" id="valRoom">–</div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="panel">
                        <div class="muted small mb-1">Kondisi</div>
                        <span id="valCond" class="pill fs-6">–</span>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="panel">
                        <div class="muted small">Ruangan aktif hari ini</div>
                        <div class="stat-value" id="valActive">–</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12">
            <div class="panel">
                <h2>Riwayat suhu dan kelembapan (20 data terakhir)</h2>
                <div class="chart-box"><canvas id="chart"></canvas></div>
            </div>
        </div>
    </div>

    <div class="panel">
        <h2>10 aktivitas terakhir</h2>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                <tr class="muted small"><th>Waktu</th><th>Suhu</th><th>Kelembapan</th><th>Ruangan</th><th>Kondisi</th><th>LED</th></tr>
                </thead>
                <tbody id="logBody"><tr><td colspan="6" class="muted">Menunggu data dari alat…</td></tr></tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    const API_URL = "{{ url('/api/dashboard-data') }}";
    const POLL_MS = 4000;                         // 3000–5000 ms sesuai kebutuhan

    const $ = (id) => document.getElementById(id);

    const chart = new Chart($('chart'), {
        type: 'line',
        data: {
            labels: [],
            datasets: [
                { label: 'Suhu (°C)', data: [], borderColor: '#d8453d', backgroundColor: '#d8453d22', tension: .3, yAxisID: 'yT', pointRadius: 2 },
                { label: 'Kelembapan (%)', data: [], borderColor: '#2c7fb8', backgroundColor: '#2c7fb822', tension: .3, yAxisID: 'yH', pointRadius: 2 },
            ],
        },
        options: {
            responsive: true, maintainAspectRatio: false, animation: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
                yT: { position: 'left',  title: { display: true, text: '°C' } },
                yH: { position: 'right', title: { display: true, text: '%' }, grid: { drawOnChartArea: false } },
            },
        },
    });

    function render(d) {
        const l = d.latest;

        $('dotOnline').classList.toggle('online', d.is_online);
        $('txtOnline').textContent = d.is_online ? 'Alat online' : (l ? 'Alat tidak mengirim data' : 'Belum ada data');
        $('valActive').textContent = d.active_today.human;

        if (l) {
            $('valTemp').textContent = l.temperature.toFixed(1);
            $('valHum').textContent  = l.humidity.toFixed(1);
            $('valRoom').textContent = l.room_status;
            $('valCond').textContent = l.condition_status;
            $('valCond').className   = 'pill fs-6 ' + l.condition_status;
            $('txtLed').textContent  = l.led_status;
            $('lastTime').textContent = l.datetime;
            ['Hijau', 'Kuning', 'Merah'].forEach(c => $('lamp' + c).classList.toggle('on', l.led_status === c));
        }

        chart.data.labels = d.chart.labels;
        chart.data.datasets[0].data = d.chart.temperature;
        chart.data.datasets[1].data = d.chart.humidity;
        chart.update('none');

        $('logBody').innerHTML = d.recent_logs.length ? d.recent_logs.map(r => `
            <tr>
                <td>${r.time}</td>
                <td>${r.temperature.toFixed(1)} °C</td>
                <td>${r.humidity.toFixed(1)} %</td>
                <td>${r.room_status}</td>
                <td><span class="pill ${r.condition_status}">${r.condition_status}</span></td>
                <td><span class="pill ${r.led_status}">${r.led_status}</span></td>
            </tr>`).join('') : '<tr><td colspan="6" class="muted">Menunggu data dari alat…</td></tr>';
    }

    async function refresh() {
        try {
            const res = await fetch(API_URL, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
            if (!res.ok) throw new Error('Server menjawab ' + res.status);
            render(await res.json());
            $('errorBox').classList.add('d-none');
        } catch (e) {
            $('errorBox').textContent = 'Gagal memuat data: ' + e.message + '. Mencoba lagi…';
            $('errorBox').classList.remove('d-none');
        }
    }

    refresh();
    setInterval(refresh, POLL_MS);
</script>
</body>
</html>
