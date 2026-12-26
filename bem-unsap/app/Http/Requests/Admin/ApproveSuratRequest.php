<?php

namespace App\Http\Requests\Admin;

use App\Models\SuratOrmawa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ApproveSuratRequest extends FormRequest
{
    /**
     * Ensure active Admin BEM may approve this Dalam Peninjauan letter.
     */
    public function authorize(): bool
    {
        $surat = $this->route('surat');
        $user = $this->user();

        if (! $surat instanceof SuratOrmawa || $user === null) {
            return false;
        }

        Gate::forUser($user)->authorize('approve', $surat);

        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('catatan_bem')) {
            $trimmed = trim((string) $this->input('catatan_bem'));
            $this->merge([
                'catatan_bem' => $trimmed === '' ? null : $trimmed,
            ]);
        }
    }

    /**
     * Validate optional expected version guard, BEM approval notes, and reply PDF.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'expected_version' => ['nullable', 'integer', 'min:1'],
            'catatan_bem' => ['nullable', 'string', 'max:2000'],
            'file_surat_balasan' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'catatan_bem.string' => 'Catatan BEM harus berupa teks yang valid.',
            'catatan_bem.max' => 'Catatan BEM maksimal 2000 karakter.',
            'file_surat_balasan.file' => 'Berkas surat balasan tidak valid.',
            'file_surat_balasan.mimes' => 'Surat balasan harus berformat PDF (.pdf).',
            'file_surat_balasan.max' => 'Ukuran surat balasan maksimal 10 MB.',
        ];
    }
}
