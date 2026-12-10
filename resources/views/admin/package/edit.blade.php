@extends('admin.layout.master')

@section('main_content')
    @include('admin.layout.nav')
    @include('admin.layout.sidebar')
    <div class="main-content">
        <section class="section">
            <div class="section-header justify-content-between">
                <h1>Ubah Paket</h1>
                <div class="ml-auto">
                    <a href="{{ route('admin_package_index') }}" class="btn btn-primary"><i class="fas fa-arrow-left"></i> Kembali</a>
                </div>
            </div>
            <div class="section-body">
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <form action="{{ route('admin_package_edit_submit',$package->id) }}" method="post"
                                    enctype="multipart/form-data">
                                    @csrf
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Foto</label>
                                                <div><img src="{{ asset('uploads/'.$package->featured_photo) }}" class="w_200"></div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Banner</label>
                                                <div><img src="{{ asset('uploads/'.$package->banner) }}" class="w_200"></div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Ganti Foto *</label>
                                                <div><div class="upload-wrapper">
                                                    <div class="mini-drop-zone">
                                                      <input type="file" name="featured_photo" name="fileInput1" class="file-input" accept="image/*">
                                                      <div class="drop-content">
                                                        <span class="drop-title"> <i class="fas fa-camera upload-icon"></i> Pilih Foto</span>
                                                      </div>
                                                    </div>
                                                    <div class="preview-container" id="previewContainer1"></div>
                                                </div></div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Ganti Banner *</label>
                                                <div><input type="file" name="banner"></div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Nama Paket *</label>
                                                <input type="text" class="form-control" name="name"
                                                    value="{{ $package->name }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Slug *</label>
                                                <input type="text" class="form-control" name="slug"
                                                    value="{{ $package->slug }}">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Deskripsi *</label>
                                        <textarea name="description" class="form-control editor" cols="30" rows="10">{{ $package->description }}</textarea>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">Harga *</label>
                                                <input type="text" class="form-control" name="price"
                                                    value="{{ $package->price }}">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label" for="child_price">Harga Anak</label>
                                                <input type="number" step="any" min="0" class="form-control" id="child_price" name="child_price"
                                                    value="{{ old('child_price', $package->child_price !== null ? (float) $package->child_price : '') }}" placeholder="Kosongkan = sama dengan harga dewasa">
                                            </div>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">Harga Lama *</label>
                                                <input type="text" class="form-control" name="old_price"
                                                    value="{{ $package->old_price }}">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">Pilih Destinasi *</label>
                                                <select name="destination_id" class="form-select">
                                                    @foreach ($destinations as $destination)
                                                        <option value="{{ $destination->id }}" @if ($package->destination_id == $destination->id) selected @endif>{{ $destination->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Map ( Kode Iframe )</label>
                                        <textarea name="map" class="form-control h_200" cols="30" rows="10">{{ $package->map }}</textarea>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Minimal Pemesanan</label>
                                        <input type="text" class="form-control" name="min_person"
                                            value="{{ $package->min_person }}">
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Maksimal Pemesanan</label>
                                        <input type="text" class="form-control" name="max_person"
                                            value="{{ $package->max_person }}">
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label"></label>
                                        <button type="submit" class="btn btn-primary">Perbarui</button>
                                    </div>
                            </div>
                        </div>
                        </form>
                    </div>
                </div>
            </div>
    </div>
    </div>
    </section>
    </div>
@endsection
