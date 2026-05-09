<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Analisis Scheduler</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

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

        .detail-card {
            border: none;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 2px 12px rgba(0, 0, 0, .06);
        }

        .detail-card .card-header {
            background: #fff;
            border-bottom: 1px solid #f0f2f5;
            padding: 1.1rem 1.5rem;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.25rem 0;
            border-bottom: 1px solid #f0f2f5;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: #6c757d;
        }

        .detail-value {
            font-size: 16px;
            font-weight: 500;
            color: #212529;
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

        .badge-warning {
            background: #fef3c7;
            color: #92400e;
            font-weight: 600;
            font-size: 12px;
        }

        .badge-danger {
            background: #fee2e2;
            color: #991b1b;
            font-weight: 600;
            font-size: 12px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 1rem;
        }

        .stat-box {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 1.25rem;
            text-align: center;
        }

        .stat-box-value {
            font-size: 32px;
            font-weight: 700;
            color: #212529;
            line-height: 1;
            margin-bottom: .35rem;
        }

        .stat-box-label {
            font-size: 12px;
            color: #6c757d;
            font-weight: 600;
            text-transform: uppercase;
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
    <div class="container py-4" style="max-width:1000px">

        {{-- ── Page Header ── --}}
        <div class="page-header">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb mb-0" style="font-size:12px">
                    <li class="breadcrumb-item"><a href="/">🏠 Beranda</a></li>
                    <li class="breadcrumb-item"><a href="/analysis-runs">Historis Scheduler</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Detail Analisis</li>
                </ol>
            </nav>
            <div class="d-flex justify-content-between align-items-end flex-wrap gap-3">
                <div>
                    <h1 class="h3 fw-bold mb-1">Detail Analisis Scheduler</h1>
                    <p class="mb-0" style="font-size:13px; opacity:.7">
                        Waktu eksekusi: {{ $run->ran_at->format('d M Y H:i:s') }}
                    </p>
                </div>
                <a href="/analysis-runs" class="btn btn-light btn-sm fw-semibold px-3">
                    ← Kembali
                </a>
            </div>
        </div>

        {{-- ── Status Card ── --}}
        <div class="row mb-4">
            <div class="col-md-6 mb-3">
                <div class="card detail-card h-100">
                    <div class="card-header">
                        <strong>Status Eksekusi</strong>
                    </div>
                    <div class="card-body">
                        <div class="detail-row">
                            <div>
                                <div class="detail-label">Status</div>
                                <div class="detail-value">
                                    @if ($run->status === 'success')
                                        <span class="badge rounded-pill px-3 py-2 badge-success">✓ Sukses</span>
                                    @else
                                        <span class="badge rounded-pill px-3 py-2 badge-failed">✕ Gagal</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="detail-row">
                            <div>
                                <div class="detail-label">Sumber</div>
                                <div class="detail-value">
                                    <span class="badge rounded-pill px-3 py-2 badge-source">
                                        {{ ucfirst($run->source) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="detail-row">
                            <div>
                                <div class="detail-label">Waktu Jalannya</div>
                                <div class="detail-value text-dark">
                                    {{ $run->ran_at->format('d M Y') }}<br>
                                    <small class="text-muted">{{ $run->ran_at->format('H:i:s') }}</small>
                                </div>
                            </div>
                        </div>
                        @if ($run->message)
                            <div class="detail-row">
                                <div>
                                    <div class="detail-label">Pesan Error</div>
                                    <div class="detail-value text-danger">
                                        <code>{{ $run->message }}</code>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ── Stats Grid ── --}}
            <div class="col-md-6">
                <div class="stats-grid">
                    <div class="stat-box">
                        <div class="stat-box-value">{{ $run->total_products }}</div>
                        <div class="stat-box-label">Total Produk</div>
                    </div>
                    <div class="stat-box" style="background: #d1fae5;">
                        <div class="stat-box-value text-success">{{ $run->ok_stock }}</div>
                        <div class="stat-box-label">Stok OK</div>
                    </div>
                    <div class="stat-box" style="background: #fef3c7;">
                        <div class="stat-box-value text-warning">{{ $run->low_stock }}</div>
                        <div class="stat-box-label">Stok Rendah</div>
                    </div>
                    <div class="stat-box" style="background: #fee2e2;">
                        <div class="stat-box-value text-danger">{{ $run->empty_stock }}</div>
                        <div class="stat-box-label">Habis</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Raw Data ── --}}
        <div class="card detail-card">
            <div class="card-header">
                <strong>Ringkasan Data</strong>
            </div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <th style="width:40%">Total Produk Dianalisis</th>
                        <td class="fw-semibold text-dark">{{ $run->total_products }}</td>
                    </tr>
                    <tr style="background: #d1fae5;">
                        <th>Produk dengan Stok OK</th>
                        <td class="fw-semibold text-success">{{ $run->ok_stock }} produk
                            ({{ $run->total_products > 0 ? round(($run->ok_stock / $run->total_products) * 100, 1) : 0 }}%)
                        </td>
                    </tr>
                    <tr style="background: #fef3c7;">
                        <th>Produk dengan Stok Rendah</th>
                        <td class="fw-semibold text-warning">{{ $run->low_stock }} produk
                            ({{ $run->total_products > 0 ? round(($run->low_stock / $run->total_products) * 100, 1) : 0 }}%)
                        </td>
                    </tr>
                    <tr style="background: #fee2e2;">
                        <th>Produk dengan Stok Habis</th>
                        <td class="fw-semibold text-danger">{{ $run->empty_stock }} produk
                            ({{ $run->total_products > 0 ? round(($run->empty_stock / $run->total_products) * 100, 1) : 0 }}%)
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        {{-- ── Detail Produk ── --}}
        @if (!empty($run->products_data) && is_array($run->products_data) && count($run->products_data) > 0)
            @php
                // Deduplicate by product name (already filtered in command, but double-check here)
                $seenNames = [];
                $uniqueProducts = [];

                foreach ($run->products_data as $product) {
                    $productName = (string) ($product['name'] ?? '');

                    // Skip jika nama sudah pernah muncul
                    if (!empty($productName) && in_array($productName, $seenNames, true)) {
                        continue;
                    }

                    if (!empty($productName)) {
                        $seenNames[] = $productName;
                    }

                    $uniqueProducts[] = $product;
                }
            @endphp

            <div class="card detail-card mt-4">
                <div class="card-header">
                    <strong>Daftar Produk ({{ count($uniqueProducts) }} unik)</strong>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:60px">ID</th>
                                    <th>Nama Produk</th>
                                    <th style="width:100px">Harga</th>
                                    <th style="width:80px">Stok</th>
                                    <th style="width:100px">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($uniqueProducts as $product)
                                    <tr>
                                        <td class="fw-semibold text-dark">{{ $product['id'] ?? '#' }}</td>
                                        <td>{{ $product['name'] ?? '-' }}</td>
                                        <td>Rp {{ number_format($product['price'] ?? 0, 0, ',', '.') }}</td>
                                        <td class="text-center fw-semibold">{{ $product['stock'] ?? 0 }}</td>
                                        <td>
                                            @php
                                                $status = strtolower($product['status'] ?? 'unknown');
                                                $statusMap = [
                                                    'ok' => ['badge' => 'badge-success', 'label' => '✓ OK'],
                                                    'low' => ['badge' => 'badge-warning', 'label' => '⚠ Rendah'],
                                                    'empty' => ['badge' => 'badge-danger', 'label' => '✕ Habis'],
                                                ];
                                                $info = $statusMap[$status] ?? [
                                                    'badge' => 'badge-secondary',
                                                    'label' => 'Unknown',
                                                ];
                                            @endphp
                                            <span class="badge rounded-pill px-2 py-1 {{ $info['badge'] }}"
                                                style="font-size:11px">
                                                {{ $info['label'] }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-3">Tidak ada data produk.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
