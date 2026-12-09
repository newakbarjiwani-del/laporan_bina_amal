<?php

namespace App\Http\Requests\Yayasan;

use App\Models\CyberKey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMasterTagihanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof CyberKey && ($user->isYayasan() || $user->isAdmfak());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'isINSTALLMENT' => ['required', Rule::in(['0', '1'])],
            'Priority' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'isINSTALLMENT.required' => 'Status cicil wajib dipilih.',
            'isINSTALLMENT.in' => 'Status cicil tidak valid.',
            'Priority.required' => 'Prioritas wajib diisi.',
            'Priority.integer' => 'Prioritas harus angka.',
            'Priority.min' => 'Prioritas minimal 0.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'isINSTALLMENT' => 'status cicil',
            'Priority' => 'prioritas',
        ];
    }
}
