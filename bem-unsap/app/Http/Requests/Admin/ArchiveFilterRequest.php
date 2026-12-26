<?php

namespace App\Http\Requests\Admin;

use App\Enums\LetterCategory;
use App\Enums\LetterStatus;
use App\Models\SuratOrmawa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ArchiveFilterRequest extends FormRequest
{
    /**
     * Ensure only active Admin BEM may query or export the centralized archive.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('viewArchive', SuratOrmawa::class);
    }

    /**
     * Validate centralized archive filters and date bounds.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:120'],
            'org' => ['nullable', 'string', 'max:150'],
            'jenis' => ['nullable', 'string', Rule::enum(LetterCategory::class)],
            'status' => ['nullable', 'string', Rule::enum(LetterStatus::class)],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'sort' => ['nullable', 'in:desc,asc'],
        ];
    }

    /**
     * Indonesian validation messages for archive filters.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jenis.Illuminate\Validation\Rules\Enum' => 'Kategori jenis surat tidak valid.',
            'status.Illuminate\Validation\Rules\Enum' => 'Filter status arsip tidak valid.',
            'date_from.date_format' => 'Format tanggal mulai harus YYYY-MM-DD.',
            'date_to.date_format' => 'Format tanggal akhir harus YYYY-MM-DD.',
            'date_to.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal mulai.',
            'sort.in' => 'Urutan arsip tidak valid.',
        ];
    }
}
