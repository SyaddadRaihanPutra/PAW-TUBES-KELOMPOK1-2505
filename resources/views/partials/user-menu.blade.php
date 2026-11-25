@php($u = auth()->user())
<div class="nav-item dropdown">
    <a href="#" class="nav-link d-flex lh-1 text-reset p-0" data-bs-toggle="dropdown" aria-label="Menu pengguna">
        <span class="avatar avatar-sm bg-primary-lt">{{ strtoupper(mb_substr($u->name, 0, 1)) }}</span>
        <div class="d-none d-xl-block ps-2">
            <div>{{ $u->name }}</div>
            <div class="mt-1 small text-secondary">{{ $u->role->label }}</div>
        </div>
    </a>
    <div class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
        <span class="dropdown-header">{{ $u->email }}</span>
        <a href="{{ route('password.edit') }}" class="dropdown-item"><x-icon name="key" class="dropdown-item-icon" />Ubah password</a>
        <div class="dropdown-divider"></div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="dropdown-item text-danger"><x-icon name="logout" class="dropdown-item-icon" />Keluar</button>
        </form>
    </div>
</div>
