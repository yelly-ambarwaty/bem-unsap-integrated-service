<?php

namespace App\Http\Requests\Admin;

use App\Models\InformasiRuangan;
use App\Rules\ValidRoomTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreInformasiRuanganRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        return $actor !== null && Gate::forUser($actor)->allows('create', InformasiRuangan::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama_fakultas' => trim((string) $this->input('nama_fakultas', '')),
            'judul_template' => trim((string) $this->input('judul_template', '')),
            'ketentuan_umum' => trim((string) $this->input('ketentuan_umum', '')),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nama_fakultas' => ['required', 'string', 'min:2', 'max:150'],
            'judul_template' => ['required', 'string', 'min:3', 'max:255'],
            'ketentuan_umum' => ['required', 'string', 'min:5', 'max:50000'],
            'file_template_surat' => ['required', 'file', new ValidRoomTemplate()],
            'is_published' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_fakultas.required' => 'Nama fakultas wajib diisi.',
            'nama_fakultas.min' => 'Nama fakultas minimal 2 karakter.',
            'judul_template.required' => 'Judul template surat wajib diisi.',
            'judul_template.min' => 'Judul template minimal 3 karakter.',
            'ketentuan_umum.required' => 'Ketentuan umum peminjaman ruangan wajib diisi.',
            'ketentuan_umum.min' => 'Ketentuan umum minimal 5 karakter.',
            'file_template_surat.required' => 'Berkas template surat (.docx atau .pdf) wajib diunggah.',
        ];
    }
}
