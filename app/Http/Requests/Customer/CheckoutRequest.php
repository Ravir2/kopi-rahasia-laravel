<?php

namespace App\Http\Requests\Customer;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        $allowedMethods = array_map(
            fn (PaymentMethod $method): string => $method->value,
            PaymentMethod::availableForCheckout()
        );

        return [
            'payment_method' => ['required', 'string', Rule::in($allowedMethods)],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'payment_method.required' => 'Silakan pilih metode pembayaran.',
            'payment_method.in' => 'Metode pembayaran tidak tersedia. Gunakan QRIS Midtrans atau Bayar di Kasir.',
        ];
    }
}
