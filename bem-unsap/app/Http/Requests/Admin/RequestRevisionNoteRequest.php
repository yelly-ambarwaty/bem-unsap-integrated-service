<?php

namespace App\Http\Requests\Admin;

use App\Models\SuratOrmawa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class RequestRevisionNoteRequest extends FormRequest
{
    /**
     * Ensure active Admin BEM may request a revision on this Dalam Peninjauan letter.
     */
    public function authorize(): bool
    {
        $surat = $this->route('surat');
        $user = $this->user();

        if (! $surat instanceof SuratOrmawa || $user === null) {
            return false;
        }

        Gate::forUser($user)->authorize('requestRevision', $surat);

        return true;
    }

    /**
     * Get validation rules for revision feedback.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'catatan_revisi' => ['required', 'string', 'min:5', 'max:2000'],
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
            'catatan_revisi.required' => 'Catatan revisi wajib diisi.',
            'catatan_revisi.min' => 'Catatan revisi minimal 5 karakter.',
            'catatan_revisi.max' => 'Catatan revisi maksimal 2000 karakter.',
        ];
    }
}
