<?php

namespace App\Http\Requests\Admin;

use App\Models\SuratOrmawa;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateOrmawaAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        $target = $this->route('user');

        return $actor !== null
            && $target instanceof User
            && Gate::forUser($actor)->allows('update', $target);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama_lengkap' => trim((string) $this->input('nama_lengkap', '')),
            'asal_organisasi' => trim((string) $this->input('asal_organisasi', '')),
            'email' => mb_strtolower(trim((string) $this->input('email', ''))),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $target = $this->route('user');
        $targetId = $target instanceof User ? $target->id_user : null;

        return [
            'nama_lengkap' => ['required', 'string', 'min:3', 'max:150'],
            'asal_organisasi' => ['required', 'string', 'min:2', 'max:150'],
            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:191',
                Rule::unique('users', 'email')->ignore($targetId, 'id_user'),
            ],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $target = $this->route('user');
                if (! $target instanceof User) {
                    return;
                }

                $newOrg = trim((string) $this->input('asal_organisasi', ''));
                $currentOrg = trim((string) $target->asal_organisasi);

                // Prevent breaking historical letter attribution once an organization has E-Surat records.
                if ($currentOrg !== '' && strcasecmp($newOrg, $currentOrg) !== 0) {
                    $hasLetters = SuratOrmawa::query()
                        ->where('id_user', $target->id_user)
                        ->exists();

                    if ($hasLetters) {
                        $validator->errors()->add(
                            'asal_organisasi',
                            'Asal organisasi tidak dapat diubah karena akun ini sudah memiliki riwayat pengajuan E-Surat. Nonaktifkan akun dan buat akun baru jika organisasi berubah.'
                        );
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_lengkap.required' => 'Nama lengkap pengurus wajib diisi.',
            'nama_lengkap.min' => 'Nama lengkap minimal 3 karakter.',
            'asal_organisasi.required' => 'Asal organisasi Ormawa wajib diisi.',
            'asal_organisasi.min' => 'Asal organisasi minimal 2 karakter.',
            'email.required' => 'Email akun wajib diisi.',
            'email.email' => 'Format email akun tidak valid.',
            'email.unique' => 'Email tersebut sudah terdaftar pada akun lain.',
        ];
    }
}
