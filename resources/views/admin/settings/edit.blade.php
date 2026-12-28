@extends('layouts.admin')

@section('title', 'Pengaturan Toko')
@section('page_title', 'Pengaturan Coffee Shop')
@section('page_subtitle', 'Atur informasi umum toko, jam operasional, lokasi, dan kontak. Pembayaran QRIS dikelola melalui Midtrans.')

@section('content')
    @php
        $groupTitles = [
            'general' => ['title' => 'Informasi Umum Coffee Shop', 'icon' => 'bi-shop'],
            'contact' => ['title' => 'Informasi Kontak & Lokasi', 'icon' => 'bi-geo-alt'],
        ];
    @endphp

    <div class="alert alert-info rounded-4 small mb-4">
        <i class="bi bi-shield-check me-1" aria-hidden="true"></i>
        Pembayaran QRIS menggunakan <strong>Midtrans Snap</strong>. Pengaturan QRIS manual telah dinonaktifkan; kredensial Midtrans hanya dikelola melalui environment server (<code>.env</code>) dan tidak ditampilkan di halaman ini.
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}">
        @csrf
        @method('PUT')

        <div class="d-grid gap-4">
            @foreach(['general', 'contact'] as $groupKey)
                @if(isset($groupedSettings[$groupKey]))
                    <div class="kr-card p-4">
                        <h2 class="h6 fw-bold kr-text-espresso text-uppercase mb-3">
                            <i class="bi {{ $groupTitles[$groupKey]['icon'] }} me-2" aria-hidden="true"></i>{{ $groupTitles[$groupKey]['title'] }}
                        </h2>
                        <div class="row g-3">
                            @foreach($groupedSettings[$groupKey] as $setting)
                                @if($setting->type === 'boolean')
                                    <div class="col-12">
                                        <div class="p-3 rounded-4 border d-flex flex-wrap justify-content-between align-items-center gap-2" style="background: var(--kr-cream);">
                                            <div>
                                                <label class="fw-bold kr-text-espresso mb-0 d-block" for="setting_{{ $setting->key }}">{{ $setting->label }}</label>
                                            </div>
                                            <div class="form-check form-switch fs-5 mb-0">
                                                <input type="hidden" name="settings[{{ $setting->key }}]" value="0">
                                                <input
                                                    class="form-check-input"
                                                    type="checkbox"
                                                    role="switch"
                                                    id="setting_{{ $setting->key }}"
                                                    name="settings[{{ $setting->key }}]"
                                                    value="1"
                                                    {{ old('settings.'.$setting->key, $setting->value) === '1' ? 'checked' : '' }}
                                                >
                                            </div>
                                        </div>
                                    </div>
                                @elseif($setting->type === 'textarea')
                                    <div class="col-12">
                                        <label for="setting_{{ $setting->key }}" class="form-label small fw-semibold">{{ $setting->label }}</label>
                                        <textarea id="setting_{{ $setting->key }}" name="settings[{{ $setting->key }}]" rows="4" class="form-control">{{ old('settings.'.$setting->key, $setting->value) }}</textarea>
                                    </div>
                                @else
                                    <div class="col-md-6">
                                        <label for="setting_{{ $setting->key }}" class="form-label small fw-semibold">{{ $setting->label }}</label>
                                        <input type="{{ $setting->type === 'email' ? 'email' : 'text' }}" id="setting_{{ $setting->key }}" name="settings[{{ $setting->key }}]" value="{{ old('settings.'.$setting->key, $setting->value) }}" class="form-control">
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </div>

        <div class="mt-4">
            <button type="submit" class="btn btn-espresso px-4" data-loading-text="Menyimpan pengaturan...">
                <i class="bi bi-save me-1" aria-hidden="true"></i>Simpan Semua Pengaturan
            </button>
        </div>
    </form>
@endsection
