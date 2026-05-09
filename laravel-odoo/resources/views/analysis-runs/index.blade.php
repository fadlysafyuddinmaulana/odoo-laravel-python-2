<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historis Analisis Scheduler</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">

    <style>
        body {
            background-color: #f0f2f5;
            min-height: 100vh;
        }

        .page-header {
            background: linear-gradient(135deg, #1e3a5f 0%, #2d6a9f 100%);
            border-radius: 16px;
            padding: 1.75rem 2rem;
            margin-bottom: 2rem;
            color: white;
        }

        .stat-card {
            border: none;
            border-radius: 14px;
            padding: 1.25rem 1.5rem;
            transition: transform .15s, box-shadow .15s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, .08) !important;
        }

        .stat-card .stat-label {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .07em;
            color: #6c757d;
            margin-bottom: .35rem;
        }

        .stat-card .stat-value {
            font-size: 28px;
            font-weight: 700;
            line-height: 1;
            margin-bottom: .25rem;
        }

        .stat-card .stat-sub {
            font-size: 11px;
            color: #adb5bd;
        }

        .stat-card .stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }

        .icon-total {
            background: #e8f0fe;
        }

        .icon-success {
            background: #d1fae5;
        }

        .icon-failed {
            background: #fee2e2;
        }

        .table-card {
            border: none;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 2px 12px rgba(0, 0, 0, .06);
        }

        .table-card .card-header {
            background: #fff;
            border-bottom: 1px solid #f0f2f5;
            padding: 1.1rem 1.5rem;
        }

        #analysisTable thead th {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: #6c757d;
            border-bottom: none;
            padding: .85rem 1rem;
            white-space: nowrap;
        }

        #analysisTable tbody td {
            font-size: 14px;
            padding: .85rem 1rem;
            vertical-align: middle;
            border-color: #f8f9fa;
        }

        #analysisTable tbody tr:hover {
            background-color: #f8faff;
        }

        .badge-success {
            background: #d1fae5;
            color: #065f46;
            font-weight: 600;
            font-size: 12px;
        }

        .badge-failed {
            background: #fee2e2;
            color: #991b1b;
            font-weight: 600;
            font-size: 12px;
        }

        .badge-source {
            background: #e8f0fe;
            color: #1e3a5f;
            font-weight: 600;
            font-size: 12px;
        }

        div.dataTables_wrapper div.dataTables_filter input,
        div.dataTables_wrapper div.dataTables_length select {
            font-size: 13px;
            border-radius: 8px;
            border: 1px solid #dee2e6;
            padding: .3rem .6rem;
        }

        div.dataTables_wrapper div.dataTables_info {
            font-size: 13px;
            color: #6c757d;
        }

        .dataTables_wrapper .pagination .page-link {
            font-size: 13px;
        }

        .breadcrumb-item a {
            color: rgba(255, 255, 255, 0.65);
            text-decoration: none;
            transition: color .15s;
        }

        .breadcrumb-item a:hover {
            color: #fff;
        }

        .breadcrumb-item.active {
            color: rgba(255, 255, 255, 0.95);
        }

        .breadcrumb-item+.breadcrumb-item::before {
            color: rgba(255, 255, 255, 0.35);
        }
    </style>
</head>

<body>
    <div class="container py-4" style="max-width:1200px">

        {{-- ── Page Header ── --}}
        <div class="page-header">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb mb-0" style="font-size:12px">
                    <li class="breadcrumb-item"><a href="/">🏠 Beranda</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Historis Scheduler</li>
                </ol>
            </nav>
            <div class="d-flex justify-content-between align-items-end flex-wrap gap-3">
                <div>
                    <h1 class="h3 fw-bold mb-1">Historis Analisis Scheduler</h1>
                    <p class="mb-0" style="font-size:13px; opacity:.7">
                        Monitoring hasil jalannya scheduler secara berkala
                    </p>
                </div>
                <a href="/products" class="btn btn-light btn-sm fw-semibold px-3">
                    ← Kembali ke Produk
                </a>
            </div>
        </div>

        {{-- ── Stat Cards ── --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="card stat-card shadow-sm h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-label">Total Runs</div>
                            <div class="stat-value text-dark">{{ $stats['total_runs'] }}</div>
                            <div class="stat-sub">semua eksekusi</div>
                        </div>
                        <div class="stat-icon icon-total">⚙️</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card stat-card shadow-sm h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-label">Sukses</div>
                            <div class="stat-value text-success">{{ $stats['successful_runs'] }}</div>
                            <div class="stat-sub">berhasil dijalankan</div>
                        </div>
                        <div class="stat-icon icon-success">✅</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card stat-card shadow-sm h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-label">Gagal</div>
                            <div class="stat-value text-danger">{{ $stats['failed_runs'] }}</div>
                            <div class="stat-sub">error atau timeout</div>
                        </div>
                        <div class="stat-icon icon-failed">❌</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card stat-card shadow-sm h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-label">Rata-rata Low Stock</div>
                            <div class="stat-value text-warning">{{ $stats['avg_low_stock'] }}</div>
                            <div class="stat-sub">per analisis</div>
                        </div>
                        <div class="stat-icon icon-failed">⚠️</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Table Card ── --}}
        <div class="card table-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <span class="fw-bold text-dark" style="font-size:15px">Tabel Historis</span>
                    <span class="ms-2 badge bg-secondary bg-opacity-10 text-secondary fw-normal"
                        style="font-size:12px">{{ $stats['total_runs'] }} records</span>
                </div>
                <small class="text-muted" style="font-size:12px">
                    Terbaru di atas
                </small>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="analysisTable" class="table table-hover align-middle mb-0 w-100">
                        <thead class="table-light">
                            <tr>
                                <th style="width:120px">Waktu Jalannya</th>
                                <th>Sumber</th>
                                <th>Status</th>
                                <th>Total Produk</th>
                                <th>Stok OK</th>
                                <th>Stok Rendah</th>
                                <th>Habis</th>
                                <th>Pesan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($runs as $run)
                                <tr>
                                    <td class="fw-medium text-dark">
                                        <a href="/analysis-runs/{{ $run->id }}" class="text-decoration-none">
                                            {{ $run->ran_at->format('d/m/Y H:i:s') }}
                                        </a>
                                    </td>
                                    <td>
                                        <span class="badge rounded-pill px-2 py-1 badge-source">
                                            {{ ucfirst($run->source) }}
                                        </span>
                                    </td>
                                    <td>
                                        @if ($run->status === 'success')
                                            <span class="badge rounded-pill px-2 py-1 badge-success">✓ Sukses</span>
                                        @else
                                            <span class="badge rounded-pill px-2 py-1 badge-failed">✕ Gagal</span>
                                        @endif
                                    </td>
                                    <td class="text-center fw-semibold text-dark">{{ $run->total_products }}</td>
                                    <td class="text-center text-success fw-semibold">{{ $run->ok_stock }}</td>
                                    <td class="text-center text-warning fw-semibold">{{ $run->low_stock }}</td>
                                    <td class="text-center text-danger fw-semibold">{{ $run->empty_stock }}</td>
                                    <td class="small text-muted">
                                        @if ($run->message)
                                            <span title="{{ $run->message }}" style="cursor:help">
                                                {{ Str::limit($run->message, 30) }}
                                            </span>
                                        @else
                                            <span class="text-success">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        Belum ada data historis scheduler. Jalankan <code>php artisan
                                            scheduler:test-all</code> terlebih dahulu.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white border-top-0 px-4 py-3 d-flex justify-content-between align-items-center">
                {{ $runs->links('pagination::bootstrap-5') }}
            </div>
        </div>

    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/lodash@4.17.21/lodash.min.js"></script>

    <script>
        $(document).ready(function() {
            console.log('Analysis runs table loaded');
        });
    </script>

</body>

</html>
