<?php

namespace App\Http\Controllers;

use App\Models\PaymentProof;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentProofFileController extends Controller
{
    use AuthorizesRequests;

    public function show(PaymentProof $paymentProof): StreamedResponse
    {
        $this->authorize('view', $paymentProof);

        abort_unless(Storage::disk('local')->exists($paymentProof->file_path), 404, 'File bukti pembayaran tidak ditemukan.');

        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $paymentProof->original_name) ?: 'bukti-pembayaran';

        return Storage::disk('local')->response($paymentProof->file_path, $safeName, [
            'Content-Type' => $paymentProof->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
