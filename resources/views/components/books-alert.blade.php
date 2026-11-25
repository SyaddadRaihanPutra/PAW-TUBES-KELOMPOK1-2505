@if (! \App\Models\Setting::current()->booksStarted())
    <div class="alert alert-info">
        <div class="d-flex"><x-icon name="info-circle" class="alert-icon" />
            <div>Pembukuan belum dimulai. {{ $slot->isEmpty() ? 'Transaksi stok, penjualan, dan kas baru dapat dicatat setelah Admin menjalankan "Mulai Pembukuan" di menu Pengaturan Toko.' : $slot }}</div>
        </div>
    </div>
@endif
