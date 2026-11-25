{{-- Modal tambah akun: disertakan langsung di halaman --}}
<div class="modal modal-blur fade" id="user-create-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            @include('users.form', ['user' => new \App\Models\User(['is_active' => true]), 'roles' => $roles])
        </div>
    </div>
</div>
