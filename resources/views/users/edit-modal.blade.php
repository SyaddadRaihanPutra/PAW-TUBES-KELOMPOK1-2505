{{-- Modal ubah akun: disertakan langsung di halaman --}}
<div class="modal modal-blur fade" id="user-edit-{{ $user->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            @include('users.form', ['user' => $user, 'roles' => $roles])
        </div>
    </div>
</div>
