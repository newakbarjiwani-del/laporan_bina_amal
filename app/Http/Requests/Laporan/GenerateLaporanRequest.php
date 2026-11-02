<?php

namespace App\Http\Requests\Laporan;

use App\Models\CyberKey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateLaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof CyberKey;
    }

    public function shouldGenerate(): bool
    {
        return $this->filled('start_date')
            && $this->filled('end_date')
            && $this->filled('unit_id');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        if (! $this->shouldGenerate()) {
            return [
                'start_date' => ['nullable', 'date'],
                'end_date' => ['nullable', 'date'],
                'unit_id' => ['nullable', 'integer'],
            ];
        }

        /** @var CyberKey $user */
        $user = $this->user();
        $accessible = $user->accessibleUnitIds();

        $unitRule = ['required', 'integer'];

        if ($accessible === null) {
            $unitRule[] = Rule::exists('mst_sekolah', 'id');
        } else {
            $unitRule[] = Rule::in($accessible);
        }

        return [
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'unit_id' => $unitRule,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'end_date.required' => 'Tanggal selesai wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'unit_id.required' => 'Unit wajib dipilih.',
            'unit_id.in' => 'Unit tidak termasuk dalam akses Anda.',
        ];
    }
}
