<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Produk</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">

    <style>
        body {
            background-color: #f0f2f5;
            min-height: 100vh;
        }

        /* ── Page Header ── */
        .page-header {
            background: linear-gradient(135deg, #1e3a5f 0%, #2d6a9f 100%);
            border-radius: 16px;
            padding: 1.75rem 2rem;
            margin-bottom: 2rem;
            color: white;
        }

        .page-header .breadcrumb-item a {
            color: rgba(255, 255, 255, 0.65);
            text-decoration: none;
            transition: color .15s;
        }

        .page-header .breadcrumb-item a:hover {
            color: #fff;
        }

        .page-header .breadcrumb-item.active {
            color: rgba(255, 255, 255, 0.95);
        }

        .page-header .breadcrumb-item+.breadcrumb-item::before {
            color: rgba(255, 255, 255, 0.35);
        }

        /* ── Stat Cards ── */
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

        .icon-ok {
            background: #d1fae5;
        }

        .icon-low {
            background: #fef3c7;
        }

        .icon-empty {
            background: #fee2e2;
        }

        /* ── Table Card ── */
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

        /* ── Product Image ── */
        .product-img {
            width: 48px;
            height: 48px;
            object-fit: cover;
            border-radius: 10px;
            border: 1px solid #e9ecef;
        }

        .img-placeholder {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            background: #f1f3f5;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ced4da;
            font-size: 9px;
            font-weight: 600;
            letter-spacing: .03em;
            border: 1px dashed #dee2e6;
        }

        /* ── Table ── */
        #productTable thead th {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: #6c757d;
            border-bottom: none;
            padding: .85rem 1rem;
            white-space: nowrap;
        }

        #productTable tbody td {
            font-size: 14px;
            padding: .85rem 1rem;
            vertical-align: middle;
            border-color: #f8f9fa;
        }

        #productTable tbody tr:hover {
            background-color: #f8faff;
        }

        #productTable tbody tr:last-child td {
            border-bottom: none;
        }

        /* ── Badges ── */
        .badge-stock-ok {
            background: #d1fae5;
            color: #065f46;
            font-weight: 600;
            font-size: 12px;
        }

        .badge-stock-low {
            background: #fef3c7;
            color: #92400e;
            font-weight: 600;
            font-size: 12px;
        }

        .badge-stock-empty {
            background: #fee2e2;
            color: #991b1b;
            font-weight: 600;
            font-size: 12px;
        }

        /* ── Alert ── */
        .alert {
            border: none;
            border-radius: 12px;
            font-size: 14px;
        }

        /* ── DataTables override ── */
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
    </style>
</head>

<body>
    @php
        $totalProducts = count($products ?? []);
        $okProducts = 0;
        $lowProducts = 0;
        $emptyProducts = 0;

        foreach ($products ?? [] as $product) {
            $stock = (float) ($product['qty_available'] ?? 0);

            if ($stock <= 0) {
                $emptyProducts++;
            } elseif ($stock <= 10) {
                $lowProducts++;
            } else {
                $okProducts++;
            }
        }
    @endphp

    <div class="container py-4" style="max-width: 1200px;">

        {{-- ── Page Header + Breadcrumb ── --}}
        <div class="page-header">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb mb-0" style="font-size:12px">
                    <li class="breadcrumb-item"><a href="/">🏠 Beranda</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Daftar Produk</li>
                </ol>
            </nav>
            <div class="d-flex justify-content-between align-items-end flex-wrap gap-3">
                <div>
                    <h1 class="h3 fw-bold mb-1">Daftar Produk</h1>
                    <p class="mb-0" style="font-size:13px; opacity:.7">
                        Manajemen &amp; monitoring stok produk Odoo
                    </p>
                </div>
                <div class="d-flex gap-2">
                    <a href="/analyze-products-view" class="btn btn-light btn-sm fw-semibold px-3">
                        📊 Lihat Analisis Python
                    </a>
                    <a href="/analysis-runs" class="btn btn-light btn-sm fw-semibold px-3">
                        📈 Historis Scheduler
                    </a>
                </div>
            </div>
        </div>

        {{-- ── Alerts ── --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-4 shadow-sm"
                role="alert">
                <span style="font-size:18px">✅</span>
                <div>{{ session('success') }}</div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
            </div>
        @elseif (!empty($dataSource) && $dataSource === 'odoo_pgsql')
            <div class="alert alert-info alert-dismissible fade show d-flex align-items-center gap-2 mb-4 shadow-sm"
                role="alert">
                <span style="font-size:18px">🗄️</span>
                <div>Data produk ditampilkan langsung dari <strong>database PostgreSQL Odoo</strong>.</div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
            </div>
        @elseif (!empty($fallbackUsed))
            <div class="alert alert-warning alert-dismissible fade show d-flex align-items-center gap-2 mb-4 shadow-sm"
                role="alert">
                <span style="font-size:18px">⚠️</span>
                <div>Odoo sedang tidak dapat dijangkau. Menampilkan <strong>data demo</strong> sementara.</div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
            </div>
        @elseif (!empty($error))
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-4 shadow-sm"
                role="alert">
                <span style="font-size:18px">❌</span>
                <div>{{ $error }}</div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
            </div>
        @elseif (session('error'))
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-4 shadow-sm"
                role="alert">
                <span style="font-size:18px">❌</span>
                <div>{{ session('error') }}</div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- ── Stat Cards ── --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="card stat-card shadow-sm h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-label">Total Produk</div>
                            <div class="stat-value text-dark" id="stat-total">{{ $totalProducts }}</div>
                            <div class="stat-sub">semua produk</div>
                        </div>
                        <div class="stat-icon icon-total">📦</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card stat-card shadow-sm h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-label">Tersedia</div>
                            <div class="stat-value text-success" id="stat-ok">{{ $okProducts }}</div>
                            <div class="stat-sub">stok &gt; 10</div>
                        </div>
                        <div class="stat-icon icon-ok">✅</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card stat-card shadow-sm h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-label">Stok Rendah</div>
                            <div class="stat-value text-warning" id="stat-low">{{ $lowProducts }}</div>
                            <div class="stat-sub">stok 1 – 10</div>
                        </div>
                        <div class="stat-icon icon-low">⚠️</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card stat-card shadow-sm h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-label">Habis</div>
                            <div class="stat-value text-danger" id="stat-empty">{{ $emptyProducts }}</div>
                            <div class="stat-sub">stok = 0</div>
                        </div>
                        <div class="stat-icon icon-empty">🚫</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Table Card ── --}}
        <div class="card table-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <span class="fw-bold text-dark" style="font-size:15px">Tabel Produk</span>
                    <span class="ms-2 badge bg-secondary bg-opacity-10 text-secondary fw-normal" id="badge-count"
                        style="font-size:12px">{{ $totalProducts }} produk</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <div class="input-group input-group-sm me-2">
                        <span class="input-group-text">Cari</span>
                        <input id="productSearchIndex" type="search" class="form-control"
                            placeholder="Cari nama atau ID">
                    </div>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text">Tampilan</span>
                        <select id="productLengthIndex" class="form-select">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="productTable" class="table table-hover align-middle mb-0 w-100">
                        <thead class="table-light">
                            <tr>
                                <th style="width:60px">No</th>
                                <th style="width:68px">Gambar</th>
                                <th>Nama Produk</th>
                                <th>Harga</th>
                                <th>Stok</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                // Group products by name to detect variants
                                $groups = [];
                                foreach ($products as $p) {
                                    $name = (string) ($p['name'] ?? '-');
                                    $groups[$name][] = $p;
                                }
                                $rowNo = 0;
                            @endphp

                            @foreach ($groups as $name => $variants)
                                @php
                                    $rowNo++;
                                    $parentId = 'grp_' . $rowNo;
                                @endphp
                                @php $first = $variants[0]; @endphp
                                <tr class="group-parent" data-group="{{ $parentId }}">
                                    <td class="fw-semibold">{{ $rowNo }}</td>
                                    <td>
                                        @if (!empty($first['image_url']))
                                            <img src="{{ $first['image_url'] }}" class="product-img"
                                                alt="{{ $name }}">
                                        @else
                                            <div class="img-placeholder">NO IMG</div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div>
                                                <span class="fw-semibold text-dark"
                                                    style="font-size:14px">{{ $name }}</span>
                                                @if (count($variants) > 1)
                                                    <div class="text-muted" style="font-size:12px">
                                                        {{ count($variants) }} variant</div>
                                                @endif
                                            </div>
                                            @if (count($variants) > 1)
                                                <button class="btn btn-sm btn-outline-secondary btn-toggle-variants"
                                                    data-target="{{ $parentId }}">Variants</button>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="fw-medium text-dark">Rp
                                        {{ number_format($first['list_price'] ?? 0, 0, ',', '.') }}</td>
                                    <td class="text-dark">
                                        {{ number_format($first['qty_available'] ?? 0, 0, ',', '.') }}</td>
                                    <td>
                                        @php $qty = (int) ($first['qty_available'] ?? 0); @endphp
                                        @if ($qty > 10)
                                            <span class="badge badge-stock-ok rounded-pill px-3 py-1">✓ Tersedia</span>
                                        @elseif ($qty > 0)
                                            <span class="badge badge-stock-low rounded-pill px-3 py-1">⚠ Stok
                                                Rendah</span>
                                        @else
                                            <span class="badge badge-stock-empty rounded-pill px-3 py-1">✕ Habis</span>
                                        @endif
                                    </td>
                                </tr>

                                @if (count($variants) > 1)
                                    @foreach ($variants as $v)
                                        <tr class="group-child d-none" data-group="{{ $parentId }}">
                                            <td></td>
                                            <td>
                                                @if (!empty($v['image_url']))
                                                    <img src="{{ $v['image_url'] }}" class="product-img"
                                                        alt="{{ $v['name'] }}">
                                                @else
                                                    <div class="img-placeholder">NO IMG</div>
                                                @endif
                                            </td>
                                            <td>{{ $v['name'] }} <small class="text-muted">(ID:
                                                    {{ $v['id'] ?? '-' }})</small></td>
                                            <td>Rp {{ number_format($v['list_price'] ?? 0, 0, ',', '.') }}</td>
                                            <td>{{ number_format($v['qty_available'] ?? 0, 0, ',', '.') }}</td>
                                            <td>
                                                @php $q = (int) ($v['qty_available'] ?? 0); @endphp
                                                @if ($q > 10)
                                                    <span class="badge badge-stock-ok rounded-pill px-3 py-1">✓
                                                        Tersedia</span>
                                                @elseif ($q > 0)
                                                    <span class="badge badge-stock-low rounded-pill px-3 py-1">⚠ Stok
                                                        Rendah</span>
                                                @else
                                                    <span class="badge badge-stock-empty rounded-pill px-3 py-1">✕
                                                        Habis</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white border-top-0 px-4 py-3">
                <div id="productPaginationIndex" class="d-flex justify-content-between align-items-center">
                    <div id="productInfoIndex" class="text-muted" style="font-size:13px">Menampilkan 0–0 dari 0</div>
                    <nav>
                        <ul id="productPagerIndex" class="pagination mb-0"></ul>
                    </nav>
                </div>
            </div>
        </div>

    </div>{{-- /container --}}

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Toggle variant rows
        $(function() {
            $(document).on('click', '.btn-toggle-variants', function(e) {
                e.preventDefault();
                var target = $(this).data('target');
                var $rows = $('tr.group-child[data-group="' + target + '"]');
                $rows.toggleClass('d-none');
                $(this).text($rows.hasClass('d-none') ? 'Variants' : 'Hide');
            });
        });

        // Lightweight datatable: search + pagination for grouped rows (index)
        (function() {
            var $table = $('#productTable');
            var $search = $('#productSearchIndex');
            var $length = $('#productLengthIndex');
            var $info = $('#productInfoIndex');
            var $pager = $('#productPagerIndex');

            function collectItems() {
                var items = [];
                $table.find('tr.group-parent').each(function() {
                    var $p = $(this);
                    var group = $p.data('group');
                    var name = $p.find('td').eq(2).text().trim().toLowerCase();
                    var idText = $p.find('td').eq(1).text().trim();
                    var $children = $table.find('tr.group-child[data-group="' + group + '"]');
                    items.push({
                        group: group,
                        name: name,
                        idText: idText,
                        $parent: $p,
                        $children: $children
                    });
                });
                return items;
            }

            var items = collectItems();
            var state = {
                page: 1,
                length: parseInt($length.val(), 10)
            };

            function renderPager(totalPages) {
                $pager.empty();
                if (totalPages <= 1) return;
                for (var i = 1; i <= totalPages; i++) {
                    var active = i === state.page ? 'active' : '';
                    $pager.append('<li class="page-item ' + active + '"><a href="#" class="page-link" data-page="' + i +
                        '">' + i + '</a></li>');
                }
            }

            function applyFilter() {
                var q = ($search.val() || '').trim().toLowerCase();
                var filtered = items.filter(function(it) {
                    if (!q) return true;
                    if (it.name.indexOf(q) !== -1) return true;
                    if ((it.idText || '').indexOf(q) !== -1) return true;
                    // check children text
                    var found = false;
                    it.$children.each(function() {
                        if ($(this).text().toLowerCase().indexOf(q) !== -1) {
                            found = true;
                            return false;
                        }
                    });
                    return found;
                });

                var total = filtered.length;
                var perPage = state.length;
                var totalPages = Math.max(1, Math.ceil(total / perPage));
                if (state.page > totalPages) state.page = totalPages;

                // hide all
                items.forEach(function(it) {
                    it.$parent.addClass('d-none');
                    it.$children.addClass('d-none');
                });

                // show only current page
                var start = (state.page - 1) * perPage;
                var end = start + perPage;
                filtered.slice(start, end).forEach(function(it) {
                    it.$parent.removeClass('d-none');
                    // if children previously toggled open, keep their visibility
                    // but default remain hidden until user clicks
                });

                renderPager(totalPages);
                var showingStart = total === 0 ? 0 : start + 1;
                var showingEnd = Math.min(total, end);
                $info.text('Menampilkan ' + showingStart + '–' + showingEnd + ' dari ' + total + '');
            }

            // events
            $search.on('input', function() {
                state.page = 1;
                applyFilter();
            });
            $length.on('change', function() {
                state.length = parseInt($(this).val(), 10);
                state.page = 1;
                applyFilter();
            });
            $pager.on('click', 'a.page-link', function(e) {
                e.preventDefault();
                state.page = parseInt($(this).data('page'), 10);
                applyFilter();
            });

            // init
            applyFilter();
        })();
    </script>

</body>

</html>
