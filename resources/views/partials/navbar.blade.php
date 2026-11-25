@php
    $is = fn (...$patterns) => request()->routeIs(...$patterns);
    $active = fn (bool $condition) => $condition ? ' active' : '';
@endphp
<div class="navbar-expand-md">
    <div class="collapse navbar-collapse" id="navbar-menu">
        <div class="navbar">
            <div class="container-xl">
                <nav class="nav-overflow" data-bs-toggle="nav-overflow" aria-label="Navigasi utama">
                    <ul class="navbar-nav">
                        <li class="nav-item">
                            <a class="nav-link{{ $active($is('dashboard')) }}" href="{{ route('dashboard') }}">
                                <span class="nav-link-icon"><x-icon name="home" /></span>
                                <span class="nav-link-title">Dashboard</span>
                            </a>
                        </li>

                        @canany(['view-products', 'view-stock'])
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle{{ $active($is('products.*', 'categories.*', 'stock.*')) }}" href="#" data-bs-toggle="dropdown" data-bs-auto-close="outside" role="button" aria-expanded="false">
                                    <span class="nav-link-icon"><x-icon name="package" /></span>
                                    <span class="nav-link-title">Persediaan</span>
                                </a>
                                <div class="dropdown-menu">
                                    @can('view-products')
                                        <a class="dropdown-item{{ $active($is('products.*')) }}" href="{{ route('products.index') }}"><x-icon name="package" class="dropdown-item-icon" />Produk</a>
                                        <a class="dropdown-item{{ $active($is('categories.*')) }}" href="{{ route('categories.index') }}"><x-icon name="category" class="dropdown-item-icon" />Kategori Produk</a>
                                    @endcan
                                    @can('view-stock')
                                        <a class="dropdown-item{{ $active($is('stock.index', 'stock.restock', 'stock.adjust')) }}" href="{{ route('stock.index') }}"><x-icon name="box" class="dropdown-item-icon" />Stok Barang</a>
                                        <a class="dropdown-item{{ $active($is('stock.history')) }}" href="{{ route('stock.history') }}"><x-icon name="history" class="dropdown-item-icon" />Riwayat Stok</a>
                                    @endcan
                                </div>
                            </li>
                        @endcanany

                        @canany(['view-sales', 'view-cash'])
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle{{ $active($is('sales.*', 'cash.*', 'cash-categories.*')) }}" href="#" data-bs-toggle="dropdown" data-bs-auto-close="outside" role="button" aria-expanded="false">
                                    <span class="nav-link-icon"><x-icon name="shopping-cart" /></span>
                                    <span class="nav-link-title">Transaksi &amp; Kas</span>
                                </a>
                                <div class="dropdown-menu">
                                    @can('manage-sales')
                                        <a class="dropdown-item{{ $active($is('sales.create')) }}" href="{{ route('sales.create') }}" data-modal-open data-modal-size="modal-xl"><x-icon name="plus" class="dropdown-item-icon" />Transaksi Baru</a>
                                    @endcan
                                    @can('view-sales')
                                        <a class="dropdown-item{{ $active($is('sales.index', 'sales.show')) }}" href="{{ route('sales.index') }}"><x-icon name="receipt" class="dropdown-item-icon" />Riwayat Penjualan</a>
                                    @endcan
                                    @can('view-cash')
                                        <a class="dropdown-item{{ $active($is('cash.index')) }}" href="{{ route('cash.index') }}"><x-icon name="wallet" class="dropdown-item-icon" />Buku Kas</a>
                                    @endcan
                                    @can('manage-cash')
                                        <a class="dropdown-item{{ $active($is('cash-categories.*')) }}" href="{{ route('cash-categories.index') }}"><x-icon name="list" class="dropdown-item-icon" />Kategori Kas</a>
                                    @endcan
                                </div>
                            </li>
                        @endcanany

                        @canany(['view-analytics', 'report-stock', 'report-sales', 'report-financial'])
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle{{ $active($is('analytics.*', 'reports.*')) }}" href="#" data-bs-toggle="dropdown" data-bs-auto-close="outside" role="button" aria-expanded="false">
                                    <span class="nav-link-icon"><x-icon name="chart-line" /></span>
                                    <span class="nav-link-title">Analitik &amp; Laporan</span>
                                </a>
                                <div class="dropdown-menu">
                                    @can('view-analytics')
                                        <a class="dropdown-item{{ $active($is('analytics.*')) }}" href="{{ route('analytics.index') }}"><x-icon name="chart-line" class="dropdown-item-icon" />Analitik Penjualan</a>
                                    @endcan
                                    @can('report-stock')
                                        <a class="dropdown-item{{ $active($is('reports.stock*')) }}" href="{{ route('reports.stock') }}"><x-icon name="report" class="dropdown-item-icon" />Laporan Stok</a>
                                    @endcan
                                    @can('report-sales')
                                        <a class="dropdown-item{{ $active($is('reports.sales*')) }}" href="{{ route('reports.sales') }}"><x-icon name="file-invoice" class="dropdown-item-icon" />Laporan Penjualan</a>
                                    @endcan
                                    @can('report-financial')
                                        <a class="dropdown-item{{ $active($is('reports.financial*')) }}" href="{{ route('reports.financial') }}"><x-icon name="report-money" class="dropdown-item-icon" />Laporan Keuangan</a>
                                    @endcan
                                </div>
                            </li>
                        @endcanany

                        @canany(['manage-users', 'manage-settings'])
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle{{ $active($is('users.*', 'settings.*')) }}" href="#" data-bs-toggle="dropdown" data-bs-auto-close="outside" role="button" aria-expanded="false">
                                    <span class="nav-link-icon"><x-icon name="settings" /></span>
                                    <span class="nav-link-title">Administrasi</span>
                                </a>
                                <div class="dropdown-menu">
                                    @can('manage-users')
                                        <a class="dropdown-item{{ $active($is('users.*')) }}" href="{{ route('users.index') }}"><x-icon name="users" class="dropdown-item-icon" />Akun Pengguna</a>
                                    @endcan
                                    @can('manage-settings')
                                        <a class="dropdown-item{{ $active($is('settings.*')) }}" href="{{ route('settings.edit') }}"><x-icon name="settings" class="dropdown-item-icon" />Pengaturan Toko</a>
                                    @endcan
                                </div>
                            </li>
                        @endcanany
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>
