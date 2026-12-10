@extends('user.layout.panel')

@section('title', __('Ubah Profil'))

@section('panel_content')
    @php $u = Auth::guard('web')->user(); @endphp

    <div class="panel-title">
        <div>
            <h1>{{ __('Ubah Profil') }}</h1>
            <p>{{ __('Data ini dipakai untuk invoice dan e-ticket Anda.') }}</p>
        </div>
    </div>

    <form action="{{ route('user_profile_submit') }}" method="post" enctype="multipart/form-data" class="d-grid gap-4">
        @csrf

        <div class="card">
            <div class="card-body p-4">
                <h2 class="h6 text-uppercase text-muted fw-bold mb-3" style="letter-spacing:.08em">{{ __('Foto Profil') }}</h2>
                <div class="d-flex flex-wrap align-items-center gap-4">
                    @if ($u->photo)
                        <img src="{{ asset('uploads/' . $u->photo) }}" alt="" class="avatar avatar-xl" id="avatarPreview">
                    @else
                        <span class="avatar avatar-xl" id="avatarInitial">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                        <img src="" alt="" class="avatar avatar-xl d-none" id="avatarPreview">
                    @endif
                    <label class="upload-tile flex-grow-1" style="max-width:420px">
                        <input type="file" name="photo" accept="image/*" id="photoInput">
                        <span class="upload-icon"><i class="fas fa-camera"></i></span>
                        <span>
                            <b class="d-block text-ink">{{ __('Ganti Foto') }}</b>
                            <span class="xsmall text-muted" data-file-label>{{ __('JPG, PNG atau GIF, maks. 2 MB') }}</span>
                        </span>
                    </label>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body p-4">
                <h2 class="h6 text-uppercase text-muted fw-bold mb-3" style="letter-spacing:.08em">{{ __('Data Diri') }}</h2>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label">{{ __('Nama Lengkap') }} <span class="text-danger">*</span></label>
                        <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $u->name) }}" required autocomplete="name">
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">{{ __('Alamat Email') }} <span class="text-danger">*</span></label>
                        <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $u->email) }}" required autocomplete="email">
                    </div>
                    <div class="col-md-6">
                        <label for="phone" class="form-label">{{ __('No Telpon') }} <span class="text-danger">*</span></label>
                        <input type="tel" id="phone" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $u->phone) }}" autocomplete="tel">
                    </div>
                    <div class="col-md-6">
                        <label for="country" class="form-label">{{ __('Negara') }} <span class="text-danger">*</span></label>
                        <input type="text" id="country" name="country" class="form-control @error('country') is-invalid @enderror" value="{{ old('country', $u->country) }}" autocomplete="country-name">
                    </div>
                    <div class="col-12">
                        <label for="address" class="form-label">{{ __('Alamat') }} <span class="text-danger">*</span></label>
                        <input type="text" id="address" name="address" class="form-control @error('address') is-invalid @enderror" value="{{ old('address', $u->address) }}" autocomplete="street-address">
                    </div>
                    <div class="col-md-4">
                        <label for="state" class="form-label">{{ __('Wilayah') }} <span class="text-danger">*</span></label>
                        <input type="text" id="state" name="state" class="form-control @error('state') is-invalid @enderror" value="{{ old('state', $u->state) }}" autocomplete="address-level1">
                    </div>
                    <div class="col-md-4">
                        <label for="city" class="form-label">{{ __('Kota') }} <span class="text-danger">*</span></label>
                        <input type="text" id="city" name="city" class="form-control @error('city') is-invalid @enderror" value="{{ old('city', $u->city) }}" autocomplete="address-level2">
                    </div>
                    <div class="col-md-4">
                        <label for="zip" class="form-label">{{ __('Kode Pos') }} <span class="text-danger">*</span></label>
                        <input type="text" id="zip" name="zip" class="form-control @error('zip') is-invalid @enderror" value="{{ old('zip', $u->zip) }}" autocomplete="postal-code">
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body p-4">
                <h2 class="h6 text-uppercase text-muted fw-bold mb-1" style="letter-spacing:.08em">{{ __('Keamanan') }}</h2>
                <p class="small text-muted mb-3">{{ __('Kosongkan jika tidak ingin mengganti kata sandi.') }}</p>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="password" class="form-label">{{ __('Kata Sandi') }}</label>
                        <div class="password-wrap">
                            <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" autocomplete="new-password">
                            <button type="button" class="toggle-password" aria-label="{{ __('Tampilkan kata sandi') }}" aria-pressed="false"><i class="far fa-eye"></i></button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="retype_password" class="form-label">{{ __('Konfirmasi Kata Sandi') }}</label>
                        <div class="password-wrap">
                            <input type="password" class="form-control @error('retype_password') is-invalid @enderror" id="retype_password" name="retype_password" autocomplete="new-password">
                            <button type="button" class="toggle-password" aria-label="{{ __('Tampilkan kata sandi') }}" aria-pressed="false"><i class="far fa-eye"></i></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end">
            <button name="form_update" value="1" type="submit" class="btn btn-primary btn-lg px-5">{{ __('Simpan Perubahan') }}</button>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        (function () {
            var input = document.getElementById('photoInput');
            var img = document.getElementById('avatarPreview');
            var initial = document.getElementById('avatarInitial');
            if (!input || !img) return;
            input.addEventListener('change', function () {
                var f = input.files && input.files[0];
                if (!f || !f.type.startsWith('image/')) return;
                img.src = URL.createObjectURL(f);
                img.classList.remove('d-none');
                if (initial) initial.classList.add('d-none');
            });
        })();
    </script>
@endpush
