@php
    $isEdit = isset($product);
    $currentImageUrl = $isEdit ? $product->image_url : '';
    $selectedLegacy = old('legacy_image', $isEdit && $product->isLegacyAsset() ? $product->image_path : '');
@endphp

<div class="row g-4">
    <div class="col-lg-7">
        <div class="kr-card p-4">
            <div class="mb-3">
                <label for="name" class="form-label small fw-semibold">Nama Produk</label>
                <input type="text" id="name" name="name" value="{{ old('name', $product->name ?? '') }}" class="form-control @error('name') is-invalid @enderror" required>
                @error('name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>

            <div class="row g-3 mb-3">
                <div class="col-sm-6">
                    <label for="category" class="form-label small fw-semibold">Kategori</label>
                    <select id="category" name="category" class="form-select @error('category') is-invalid @enderror" required>
                        @foreach($categories as $key => $label)
                            <option value="{{ $key }}" {{ old('category', $product->category ?? 'coffee') === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('category')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="col-sm-6">
                    <label for="price" class="form-label small fw-semibold">Harga (Rp)</label>
                    <input type="number" id="price" name="price" step="1" min="100" value="{{ old('price', isset($product) ? (int) $product->price : '') }}" class="form-control @error('price') is-invalid @enderror" placeholder="25000" required>
                    @error('price')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label small fw-semibold">Deskripsi</label>
                <textarea id="description" name="description" rows="4" class="form-control @error('description') is-invalid @enderror" placeholder="Ceritakan cita rasa dan komposisi menu...">{{ old('description', $product->description ?? '') }}</textarea>
                @error('description')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>

            <div class="d-flex flex-wrap gap-4 pt-2">
                <div class="form-check form-switch">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" {{ old('is_active', $product->is_active ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label small fw-semibold" for="is_active">Produk Aktif</label>
                </div>
                <div class="form-check form-switch">
                    <input type="hidden" name="is_featured" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_featured" name="is_featured" value="1" {{ old('is_featured', $product->is_featured ?? false) ? 'checked' : '' }}>
                    <label class="form-check-label small fw-semibold" for="is_featured">Tampilkan sebagai Unggulan</label>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="kr-card p-4">
            <h2 class="h6 fw-bold kr-text-espresso text-uppercase mb-3">Gambar Produk</h2>

            <div class="text-center mb-3 p-2 bg-light rounded-3 border">
                <img id="productImagePreview" src="{{ $currentImageUrl }}" alt="Preview gambar produk" class="img-fluid rounded-3 {{ $currentImageUrl ? '' : 'd-none' }}" style="max-height: 200px; object-fit: cover;">
                @if(!$currentImageUrl)
                    <div class="text-muted small py-3">Pilih gambar bawaan atau unggah gambar baru.</div>
                @endif
            </div>

            <div class="mb-3">
                <label for="productImageUpload" class="form-label small fw-semibold">Upload Gambar Baru (Opsional)</label>
                <input type="file" id="productImageUpload" name="image" accept=".jpg,.jpeg,.png,.webp" class="form-control form-control-sm @error('image') is-invalid @enderror" data-preview-target="#productImagePreview">
                <div class="form-text">JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.</div>
                @error('image')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>

            <div class="small fw-semibold mb-2">Atau Pilih 10 Gambar Bawaan Flutter:</div>
            <div class="row g-2">
                @foreach($legacyImages as $path => $label)
                    <div class="col-4 col-sm-3 col-lg-4">
                        <label class="kr-legacy-choice d-block w-100" title="{{ $label }}">
                            <input type="radio" name="legacy_image" value="{{ $path }}" class="d-none" data-preview-url="{{ asset($path) }}" {{ $selectedLegacy === $path ? 'checked' : '' }}>
                            <div class="kr-legacy-tile">
                                <img src="{{ asset($path) }}" alt="{{ $label }}">
                            </div>
                        </label>
                    </div>
                @endforeach
            </div>
            @error('legacy_image')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
        </div>
    </div>
</div>

<div class="mt-4 d-flex gap-2">
    <button type="submit" class="btn btn-espresso px-4" data-loading-text="Menyimpan...">
        <i class="bi bi-save me-1"></i>{{ $isEdit ? 'Simpan Perubahan' : 'Tambah Produk' }}
    </button>
    <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary rounded-3 px-3">Batal</a>
</div>
