<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class StoreReadingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reading_month' => [
                function ($attribute, $value, $fail) {
                    if ($this->isTesting && empty($value)) {
                        return $fail('Reading month is required.');
                    }
                }
            ],
            'account_no' => [
                'required',
                function ($attribute, $value, $fail) {
                    if (!DB::table('concessioner_accounts')
                        ->where('account_no', $value)
                        ->exists()) {
                        $fail('The meter no. or account no. does not exist.');
                    }
                },
            ],
            'previous_reading' => 'required|integer',
            'present_reading' => 'required|integer',
            'is_high_consumption' => 'required|in:yes,no',
            'isReRead' => 'required|in:true,false',
            'reference_no' => 'nullable|exists:bill,reference_no'
        ];
    }
}
