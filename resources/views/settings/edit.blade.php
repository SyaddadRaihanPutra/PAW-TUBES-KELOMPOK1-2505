@extends('layouts.app')
@section('title', 'Pengaturan Toko dan Pembukuan')
@section('pretitle', 'Administrasi')
@section('actions')
    @if ($setting->booksStarted())
        <form method="POST" action="{{ route('settings.lock') }}" class="m-0">
            @csrf
            <input type="hidden" name="locked" value="{{ $setting->isLocked() ? 0 : 1 }}">
            <button type="submit" class="btn {{ $setting->isLocked() ? 'btn-outline-primary' : 'btn-outline-danger' }}">
                <x-icon :name="$setting->isLocked() ? 'lock-open' : 'lock'" size="16" />
                {{ $setting->isLocked() ? 'Buka kunci pembukuan' : 'Kunci pembukuan' }}
            </button>
        </form>
    @endif
@endsection
@section('content')
@php($started = $setting->booksStarted())
@php($locked = $setting->isLocked())
<div class="row row-cards g-3">
    <div class="col-xl-4">
        <form method="POST" action="{{ route('settings.update') }}" class="card h-100" novalidate>
            @csrf @method('PUT')
            <div class="card-header">
                <h3 class="card-title">Identitas toko</h3>
                <div class="card-actions"><span class="badge bg-primary-lt">Selalu dapat diubah</span></div>
            </div>
            <div class="card-body">
                <p class="text-secondary small mb-3">Digunakan sebagai kop pada laporan dan dokumen toko.</p>
                <div class="mb-3">
                    <label class="form-label required" for="store_name">Nama toko</label>
                    <input id="store_name" name="store_name" value="{{ old('store_name', $setting->store_name) }}" class="form-control @error('store_name') is-invalid @enderror">
                    @error('store_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-0">
                    <label class="form-label" for="address">Alamat</label>
                    <textarea id="address" name="address" rows="4" class="form-control @error('address') is-invalid @enderror">{{ old('address', $setting->address) }}</textarea>
                    @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="card-footer border-top">
                <button type="submit" class="btn btn-primary w-100"><x-icon name="check" size="16" /> Simpan identitas</button>
            </div>
        </form>
    </div>

    <div class="col-xl-8">
        <div class="card h-100">
            <div class="card-header">
                <h3 class="card-title">Pembukuan</h3>
                <div class="card-actions">
                    <span class="badge {{ ! $started ? 'bg-secondary-lt' : ($locked ? 'bg-yellow-lt' : 'bg-green-lt') }}">
                        {{ ! $started ? 'Belum dimulai' : ($locked ? 'Terkunci' : 'Terbuka untuk diedit') }}
                    </span>
                </div>
            </div>

            @if (! $started)
                <form id="start-books-form" method="POST" action="{{ route('settings.start') }}" novalidate>
                    @csrf
                    <div class="card-body">
                        <div class="d-flex text-secondary small mb-3">
                            <x-icon name="info-circle" size="16" class="me-2 mt-1" />
                            <div>Isi tanggal mulai dan kas awal, lalu jalankan pembukuan. Setelah dimulai, pengaturan akan terkunci dan dapat dibuka kembali melalui tombol <strong>Buka kunci pembukuan</strong>.</div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label required" for="start_date">Tanggal mulai pembukuan</label>
                                <input type="date" id="start_date" name="books_start_date" max="{{ today()->toDateString() }}" value="{{ old('books_start_date', optional($setting->books_start_date)->toDateString() ?? today()->toDateString()) }}" class="form-control @error('books_start_date') is-invalid @enderror">
                                @error('books_start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required" for="start_cash">Kas awal (Rp)</label>
                                <input type="number" id="start_cash" name="opening_cash" min="0" step="1" value="{{ old('opening_cash', (int) $setting->opening_cash) }}" class="form-control @error('opening_cash') is-invalid @enderror">
                                @error('opening_cash')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="card-footer border-top d-flex flex-wrap gap-2 align-items-center justify-content-between">
                        <span class="text-secondary small">Nilai persediaan awal dihitung otomatis dari stok awal produk.</span>
                        <button type="submit" class="btn btn-success"><x-icon name="check" size="16" /> Mulai Pembukuan</button>
                    </div>
                </form>
            @else
                <form method="POST" action="{{ route('settings.update') }}" novalidate>
                    @csrf @method('PUT')
                    <input type="hidden" name="store_name" value="{{ old('store_name', $setting->store_name) }}">
                    <input type="hidden" name="address" value="{{ old('address', $setting->address) }}">
                    <div class="card-body">
                        @if ($locked)
                            <div class="d-flex text-secondary small mb-3">
                                <x-icon name="lock" size="16" class="me-2 mt-1" />
                                <div>Pengaturan pembukuan terkunci. Klik <strong>Buka kunci pembukuan</strong> di bagian atas untuk mengubah tanggal mulai dan kas awal.</div>
                            </div>
                        @endif
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="books_start_date">Tanggal mulai pembukuan</label>
                                <input type="date" id="books_start_date" name="books_start_date" max="{{ today()->toDateString() }}" value="{{ old('books_start_date', optional($setting->books_start_date)->toDateString()) }}" class="form-control @error('books_start_date') is-invalid @enderror" @disabled($locked)>
                                @error('books_start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="opening_cash">Kas awal (Rp)</label>
                                <input type="number" id="opening_cash" name="opening_cash" min="0" step="1" value="{{ old('opening_cash', (int) $setting->opening_cash) }}" class="form-control @error('opening_cash') is-invalid @enderror" @disabled($locked)>
                                @error('opening_cash')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <div class="form-label text-secondary">Nilai persediaan awal</div>
                                <div class="form-control-plaintext fw-bold">{{ rupiah($openingInventory) }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-label text-secondary">Modal awal</div>
                                <div class="form-control-plaintext fw-bold text-primary">{{ rupiah((float) $setting->opening_cash + $openingInventory) }}</div>
                            </div>
                        </div>
                        <div class="form-hint mt-3">Dimulai pada {{ $setting->books_started_at->format('d/m/Y H:i') }} &middot; perubahan tanggal mulai tidak boleh melebihi transaksi pertama.</div>
                    </div>
                    <div class="card-footer border-top d-flex flex-wrap gap-2 align-items-center justify-content-between">
                        <span class="text-secondary small">{{ $locked ? 'Buka kunci untuk mengubah pembukuan.' : 'Perubahan akan langsung diperbarui.' }}</span>
                        <button type="submit" class="btn btn-primary" @disabled($locked)><x-icon name="check" size="16" /> Simpan pembukuan</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
