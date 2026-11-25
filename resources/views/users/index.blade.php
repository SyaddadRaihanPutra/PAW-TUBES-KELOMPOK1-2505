@extends('layouts.app')
@section('title', 'Akun Pengguna')
@section('pretitle', 'Administrasi')
@section('actions')
    <a href="#user-create-modal" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#user-create-modal"><x-icon name="plus" /> Tambah akun</a>
@endsection
@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Daftar akun pengguna</h3>
        <div class="card-actions"><span class="badge bg-secondary-lt">{{ $users->total() }} akun</span></div>
    </div>
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 filter-bar">
            <div class="col-md-4"><input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari nama atau email..."></div>
            <div class="col-md-3"><select name="role_id" class="form-select"><option value="">Semua peran</option>@foreach ($roles as $r)<option value="{{ $r->id }}" @selected(request('role_id') == $r->id)>{{ $r->label }}</option>@endforeach</select></div>
            <div class="col-md-2"><select name="is_active" class="form-select"><option value="">Semua status</option><option value="1" @selected(request('is_active') === '1')>Aktif</option><option value="0" @selected(request('is_active') === '0')>Nonaktif</option></select></div>
            <div class="col-auto"><button class="btn"><x-icon name="filter" /> Terapkan</button></div>
            <div class="col-auto"><a href="{{ route('users.index') }}" class="btn btn-link">Reset</a></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>{!! sort_link('name', 'Nama') !!}</th><th>{!! sort_link('email', 'Email') !!}</th><th>Peran</th><th>Status</th><th>{!! sort_link('created_at', 'Dibuat') !!}</th><th class="w-1"></th></tr></thead>
            <tbody>
            @forelse ($users as $u)
                @php($self = $u->is(auth()->user()))
                <tr>
                    <td>{{ $u->name }} @if ($self)<span class="badge bg-blue-lt">Anda</span>@endif</td>
                    <td>{{ $u->email }}</td>
                    <td>{{ $u->role->label }}</td>
                    <td><span class="badge {{ $u->is_active ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td class="small text-secondary">{{ $u->created_at->format('d/m/Y') }}</td>
                    <td class="text-nowrap">
                        <a href="#user-edit-{{ $u->id }}" class="btn btn-sm btn-icon" title="Ubah" data-bs-toggle="modal" data-bs-target="#user-edit-{{ $u->id }}"><x-icon name="pencil" /></a>
                        @unless ($self)
                            <form action="{{ route('users.toggle', $u) }}" method="POST" class="d-inline" @if ($u->is_active) data-confirm="Nonaktifkan akun {{ $u->name }}? Akun tidak akan bisa login." @endif>
                                @csrf @method('PATCH')
                                <button class="btn btn-sm">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                            <form action="{{ route('users.destroy', $u) }}" method="POST" class="d-inline" data-confirm="Hapus akun {{ $u->name }}?">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-icon btn-ghost-danger" title="Hapus"><x-icon name="trash" /></button>
                            </form>
                        @endunless
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-4">Tidak ada akun yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($users->hasPages())<div class="card-footer">{{ $users->links() }}</div>@endif
</div>
@include('users.create-modal')
@foreach ($users as $u)@include('users.edit-modal', ['user' => $u, 'roles' => $roles])@endforeach
@endsection
