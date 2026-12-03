<?php

namespace App\Http\Requests;

use App\Models\Parcel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ParcelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // enforced in the controller via policy
    }

    public static function baseRules(): array
    {
        return [
            'merchant_reference' => ['nullable', 'string', 'max:60'],
            'pickup_address' => ['nullable', 'string', 'max:255'],
            'recipient_name' => ['required', 'string', 'max:120'],
            'recipient_phone' => ['required', 'string', 'max:30'],
            'recipient_email' => ['nullable', 'email', 'max:150'],
            'recipient_address' => ['required', 'string', 'max:255'],
            'recipient_city' => ['nullable', 'string', 'max:80'],
            'category' => ['required', Rule::in(array_keys(Parcel::CATEGORIES))],
            'weight' => ['required', 'numeric', 'min:0.1', 'max:500'],
            'description' => ['nullable', 'string', 'max:500'],
            'cod_amount' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
        ];
    }

    public function rules(): array
    {
        $user = $this->user();
        $rules = self::baseRules();

        if (! $user->role->isMerchant()) {
            $rules['merchant_id'] = [$this->isMethod('post') ? 'required' : 'sometimes', 'exists:merchants,id'];
        }
        if ($user->isAdmin()) {
            $rules['branch_id'] = ['nullable', 'exists:branches,id'];
        }
        if ($user->role->isOperations()) {
            $rules['delivery_charge'] = ['nullable', 'numeric', 'min:0', 'max:100000'];
        }

        return $rules;
    }
}
