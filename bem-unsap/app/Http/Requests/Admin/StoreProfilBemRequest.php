<?php

namespace App\Http\Requests\Admin;

use App\Enums\ContentCategory;
use App\Models\ProfilBem;
use App\Rules\ValidPortalImage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreProfilBemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        return $actor !== null && Gate::forUser($actor)->allows('create', ProfilBem::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'judul' => trim((string) $this->input('judul', '')),
            'isi_konten' => trim((string) $this->input('isi_konten', '')),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $isAgenda = $this->input('kategori_konten') === ContentCategory::AGENDA->value;

        return [
            'kategori_konten' => ['required', Rule::enum(ContentCategory::class)],
            'judul' => ['required', 'string', 'min:3', 'max:255'],
            'isi_konten' => ['required', 'string', 'min:3', 'max:50000'],
            'tanggal_agenda' => $isAgenda ? ['required', 'date'] : ['nullable', 'date'],
            'is_published' => ['nullable', 'boolean'],
            'lampiran_media' => ['nullable', 'file', new ValidPortalImage()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kategori_konten.required' => 'Kategori konten wajib dipilih.',
            'kategori_konten.enum' => 'Kategori konten tidak dikenali.',
            'judul.required' => 'Judul konten wajib diisi.',
            'judul.min' => 'Judul konten minimal 3 karakter.',
            'isi_konten.required' => 'Isi konten wajib diisi.',
            'isi_konten.min' => 'Isi konten minimal 3 karakter.',
            'tanggal_agenda.required' => 'Tanggal kegiatan wajib diisi untuk kategori Agenda Proker.',
            'tanggal_agenda.date' => 'Format tanggal kegiatan tidak valid.',
        ];
    }
}
