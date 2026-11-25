@if (session('success'))
    <script>toastr.success(@json(session('success')), 'Berhasil');</script>
@endif
@if (session('error'))
    <script>toastr.error(@json(session('error')), 'Gagal');</script>
@endif
@if ($errors->any() && ! View::hasSection('hide-errors'))
    @php
        $messages = $errors->all();
        $detail = implode("\n", array_slice($messages, 0, 3));
        if (count($messages) > 3) {
            $detail .= "\nMasih ada ".(count($messages) - 3)." kesalahan lainnya.";
        }
    @endphp
    <script>toastr.warning(@json($detail), 'Periksa kembali isian Anda.');</script>
@endif
