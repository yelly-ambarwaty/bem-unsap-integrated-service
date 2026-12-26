<?php

namespace App\Http\Requests\Admin;

use App\Enums\ArchiveType;
use App\Models\ArsipBem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreArsipBemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        return $actor !== null && Gate::forUser($actor)->allows('create', ArsipBem::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nomor_surat' => trim((string) $this->input('nomor_surat', '')),
            'perihal' => trim((string) $this->input('perihal', '')),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nomor_surat' => ['required', 'string', 'max:120'],
            'perihal' => ['required', 'string', 'max:255'],
            'jenis_arsip' => [
                'required',
                'string',
                Rule::in([
                    ArchiveType::SURAT_MASUK->value,
                    ArchiveType::SURAT_KELUAR->value,
                ]),
            ],
            'tgl_surat' => ['required', 'date'],
            'file_pdf' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nomor_surat.required' => 'Nomor surat wajib diisi.',
            'nomor_surat.max' => 'Nomor surat maksimal 120 karakter.',
            'perihal.required' => 'Perihal surat wajib diisi.',
            'perihal.max' => 'Perihal surat maksimal 255 karakter.',
            'jenis_arsip.required' => 'Jenis arsip wajib dipilih.',
            'jenis_arsip.in' => 'Jenis arsip harus Surat Masuk atau Surat Keluar.',
            'tgl_surat.required' => 'Tanggal surat wajib diisi.',
            'tgl_surat.date' => 'Format tanggal surat tidak valid.',
            'file_pdf.required' => 'Berkas PDF wajib diunggah.',
            'file_pdf.file' => 'Berkas unggahan tidak valid.',
            'file_pdf.mimes' => 'Berkas arsip harus berformat PDF (.pdf).',
            'file_pdf.max' => 'Ukuran berkas PDF maksimal 10 MB.',
        ];
    }
}
