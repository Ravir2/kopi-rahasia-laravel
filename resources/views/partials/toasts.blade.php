@php
    $flashMap = [
        'success' => ['bg' => 'text-bg-success', 'icon' => 'bi-check-circle-fill'],
        'warning' => ['bg' => 'text-bg-warning', 'icon' => 'bi-exclamation-triangle-fill'],
        'error'   => ['bg' => 'text-bg-danger', 'icon' => 'bi-x-circle-fill'],
        'info'    => ['bg' => 'text-bg-primary', 'icon' => 'bi-info-circle-fill'],
    ];
@endphp

<div class="toast-container position-fixed end-0 p-3" style="top: 82px; z-index: 1090;">
    @foreach($flashMap as $key => $meta)
        @if(session($key))
            <div class="toast align-items-center {{ $meta['bg'] }} border-0 shadow-lg rounded-4" role="status" aria-live="polite" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body d-flex align-items-start gap-2 py-3 px-3">
                        <i class="bi {{ $meta['icon'] }} fs-6" aria-hidden="true"></i>
                        <span class="small fw-medium">{{ session($key) }}</span>
                    </div>
                    <button type="button" class="btn-close {{ $key === 'warning' ? '' : 'btn-close-white' }} me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup notifikasi"></button>
                </div>
            </div>
        @endif
    @endforeach
</div>

@if($errors->any())
    <div class="kr-container mt-3">
        <div id="krErrorSummary" class="kr-error-summary" role="alert" tabindex="-1" aria-labelledby="krErrorSummaryTitle">
            <div class="d-flex align-items-start gap-3">
                <i class="bi bi-exclamation-circle-fill fs-5 mt-1 flex-shrink-0" aria-hidden="true"></i>
                <div class="flex-grow-1">
                    <h2 id="krErrorSummaryTitle" class="h6 fw-bold mb-1">Mohon periksa kembali input Anda:</h2>
                    <ul class="mb-0 small ps-3">
                        @foreach($errors->keys() as $field)
                            @foreach($errors->get($field) as $message)
                                <li>
                                    <a href="#{{ \Illuminate\Support\Str::before($field, '.') }}">{{ $message }}</a>
                                </li>
                            @endforeach
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const summary = document.getElementById('krErrorSummary');
            if (summary) summary.focus();
        });
    </script>
@endif
