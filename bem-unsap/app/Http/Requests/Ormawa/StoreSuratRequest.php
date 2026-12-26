<?php

namespace App\Http\Requests\Ormawa;

use App\Enums\LetterCategory;
use App\Models\SuratOrmawa;
use App\Rules\ValidPdfDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSuratRequest extends FormRequest
{
    /**
     * Determine if the authenticated user may submit an E-Surat.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('create', SuratOrmawa::class);
    }

    /**
     * Get validation rules for initial E-Surat submission.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'nomor_surat' => ['required', 'string', 'max:120'],
            'jenis_surat' => ['required', 'string', Rule::enum(LetterCategory::class)],
            'perihal' => ['required', 'string', 'max:255'],
            'file_surat_pdf' => ['required', new ValidPdfDocument()],
        ];
    }

    /**
     * Indonesian validation error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nomor_surat.required' => 'Nomor surat wajib diisi.',
            'nomor_surat.max' => 'Nomor surat maksimal 120 karakter.',
            'jenis_surat.required' => 'Jenis surat wajib dipilih.',
            'jenis_surat.Illuminate\Validation\Rules\Enum' => 'Jenis surat yang dipilih tidak valid.',
            'perihal.required' => 'Perihal surat wajib diisi.',
            'perihal.max' => 'Perihal surat maksimal 255 karakter.',
            'file_surat_pdf.required' => 'Berkas PDF surat wajib diunggah.',
        ];
    }
}
