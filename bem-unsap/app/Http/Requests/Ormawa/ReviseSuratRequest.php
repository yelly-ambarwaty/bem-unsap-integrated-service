<?php

namespace App\Http\Requests\Ormawa;

use App\Models\SuratOrmawa;
use App\Rules\ValidPdfDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ReviseSuratRequest extends FormRequest
{
    /**
     * Ensure the authenticated Ormawa owns the letter and it is in Perlu Revisi status.
     */
    public function authorize(): bool
    {
        $surat = $this->route('surat');
        $user = $this->user();

        if (! $surat instanceof SuratOrmawa || $user === null) {
            return false;
        }

        Gate::forUser($user)->authorize('revise', $surat);

        return true;
    }

    /**
     * Get validation rules for PDF revision resubmission.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'file_revisi_pdf' => ['required', new ValidPdfDocument()],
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
            'file_revisi_pdf.required' => 'Berkas PDF revisi wajib diunggah.',
        ];
    }
}
