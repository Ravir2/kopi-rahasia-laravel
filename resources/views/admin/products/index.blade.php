@extends('layouts.admin')

@section('title', 'Kelola Produk')
@section('page_title', 'Kelola Produk')
@section('page_subtitle', 'Tambah, ubah, aktifkan/nonaktifkan, atau hapus menu Kopi Rahasia')

@section('content')
    <div class="kr-card p-3 p-md-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
            <form method="GET" action="{{ route('admin.products.index') }}" class="row g-2 flex-grow-1 align-items-end">
                <div class="col-md-4">
                    <label for="q" class="form-label small fw-semibold mb-1">Cari Produk</label>
                    <input type="text" id="q" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Nama atau deskripsi...">
                </div>
                <div class="col-md-3">
                    <label for="category" class="form-label small fw-semibold mb-1">Kategori</label>
                    <select id="category" name="category" class="form-select form-select-sm">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $key => $label)
                            <option value="{{ $key }}" {{ $selectedCategory === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="status" class="form-label small fw-semibold mb-1">Status</label>
                    <select id="status" name="status" class="form-select form-select-sm">
                        <option value="">Semua Status</option>
                        <option value="active" {{ $selectedStatus === 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="inactive" {{ $selectedStatus === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-espresso flex-grow-1">Filter</button>
                    <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
            <a href="{{ route('admin.products.create') }}" class="btn btn-accent">
                <i class="bi bi-plus-lg me-1"></i>Tambah Produk
            </a>
        </div>
    </div>

    <div class="kr-card overflow-hidden">
        @if($products->isEmpty())
            <div class="kr-empty-state">
                <i class="bi bi-cup-hot d-block mb-2"></i>
                <h2 class="h6 fw-bold text-dark">Belum Ada Produk</h2>
                <p class="small mb-3">Tambahkan menu pertama Anda atau reset filter pencarian.</p>
                <a href="{{ route('admin.products.create') }}" class="btn btn-espresso btn-sm">Tambah Produk</a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table kr-table mb-0">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <th>Status</th>
                            <th>Unggulan</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($products as $product)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="rounded-3 border" style="width: 56px; height: 56px; object-fit: cover;">
                                        <div>
                                            <div class="fw-bold">{{ $product->name }}</div>
                                            <div class="text-muted small">{{ \Illuminate\Support\Str::limit($product->description, 50) }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="kr-category-pill">{{ $product->category_label }}</span></td>
                                <td class="fw-semibold">{{ \App\Support\Format::rupiah($product->price) }}</td>
                                <td>
                                    <span class="badge rounded-pill {{ $product->is_active ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border' }}">
                                        {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    @if($product->is_featured)
                                        <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle"><i class="bi bi-star-fill me-1"></i>Ya</span>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <form method="POST" action="{{ route('admin.products.toggle', $product) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm {{ $product->is_active ? 'btn-outline-secondary' : 'btn-outline-success' }}" title="{{ $product->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                                <i class="bi {{ $product->is_active ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
                                            </button>
                                        </form>
                                        <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sm btn-outline-espresso" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST" action="{{ route('admin.products.destroy', $product) }}" data-confirm-title="Hapus Produk" data-confirm="Yakin ingin menghapus produk '{{ $product->name }}'? Riwayat pesanan lama tetap aman.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-top d-flex justify-content-center">
                {{ $products->links() }}
            </div>
        @endif
    </div>
@endsection
