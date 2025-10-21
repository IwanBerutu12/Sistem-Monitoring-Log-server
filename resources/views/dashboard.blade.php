<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NIDS Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@picocss/pico@2/css/pico.min.css" />
    <meta http-equiv="refresh" content="60">
    <style>
        body { padding: 2rem; }
        .container { max-width: 1280px; }
    </style>
</head>
<body>
    <main class="container">
        {{-- Ensure variables exist when the view is rendered from any route --}}
        @php
            $logs = isset($logs) ? $logs : collect();
            $topSourceIps = isset($topSourceIps) ? $topSourceIps : collect();
            $threatScores = isset($threatScores) ? $threatScores : collect();
        @endphp
        <header>
            <hgroup>
                <h1>🛡️ Network Security Dashboard 🛡️</h1>
                <h2>Menampilkan aktivitas jaringan secara real-time.</h2>
            </hgroup>
        </header>

        <section>
            <h3>Top 5 Sumber Koneksi Terbanyak</h3>
            <div style="width: 100%; max-width: 800px; margin: auto;">
                <canvas id="topIpsChart"></canvas>
            </div>
        </section>

        <section>
            <h3>Log Koneksi Terbaru</h3>
            <figure>
                <table class="striped">
                    <thead>
                        <tr>
                            <th scope="col">Waktu</th>
                            <th scope="col">IP Sumber</th>
                            <th scope="col">Port</th>
                            <th scope="col">IP Tujuan</th>
                            <th scope="col">Port</th>
                            <th scope="col">Protokol</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            <tr>
                                <td>{{ \Carbon\Carbon::createFromTimestamp($log->ts)->format('Y-m-d H:i:s') }}</td>
                                <td><strong>{{ $log->source_ip }}</strong></td>
                                <td>{{ $log->source_port }}</td>
                                <td>{{ $log->destination_ip }}</td>
                                <td>{{ $log->destination_port }}</td>
                                <td>{{ strtoupper($log->proto) }}</td>
                                <td>{{ $log->conn_state }}</td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('block.ip') }}" style="display:inline">
                                        @csrf
                                        <input type="hidden" name="ip" value="{{ $log->source_ip }}">
                                        <input type="hidden" name="reason" value="manual_from_dashboard">
                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Block IP {{ $log->source_ip }} ?')">
                                            Block
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">Tidak ada data log yang ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </figure>
        </section>

        <section>
            <h3>Threat Scores</h3>
            <figure>
                <table class="striped">
                    <thead>
                        <tr>
                            <th scope="col">IP Address</th>
                            <th scope="col">Score</th>
                            <th scope="col">Status</th>
                            <th scope="col">Updated</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($threatScores as $ts)
                            <tr>
                                <td><strong>{{ $ts->ip_address }}</strong></td>
                                <td>{{ $ts->score }}</td>
                                <td>{{ $ts->status }}</td>
                                <td>{{ $ts->updated_at->format('Y-m-d H:i:s') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">Tidak ada threat scores.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </figure>
        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Ambil data dari PHP (dikonversi ke JSON oleh Blade)
        const topIpsData = @json($topSourceIps);

        // Siapkan data untuk grafik
        const labels = topIpsData.map(item => item.source_ip);
        const data = topIpsData.map(item => item.total);

        // Konfigurasi grafik
        const config = {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Jumlah Koneksi',
                    data: data,
                    backgroundColor: 'rgba(99, 245, 255, 1)',
                    borderColor: 'rgba(99, 245, 255, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                scales: {
                    y: {
                        beginAtZero: true
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        };

        // Render grafik
        new Chart(
            document.getElementById('topIpsChart'),
            config
        );
    </script>
</body>
</html>
