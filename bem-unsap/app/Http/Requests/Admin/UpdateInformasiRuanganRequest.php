<?php

namespace App\Http\Requests\Admin;

use App\Models\InformasiRuangan;
use App\Rules\ValidRoomTemplate;
use Illuminate\Support\Facades\Gate;

class UpdateInformasiRuanganRequest extends StoreInformasiRuanganRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        $info = $this->route('info');

        return $actor !== null
            && $info instanceof InformasiRuangan
            && Gate::forUser($actor)->allows('update', $info);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['file_template_surat'] = ['nullable', 'file', new ValidRoomTemplate()];

        return $rules;
    }
}
