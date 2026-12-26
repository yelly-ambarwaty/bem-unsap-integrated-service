<?php

namespace App\Http\Requests\Admin;

use App\Models\ProfilBem;
use Illuminate\Support\Facades\Gate;

class UpdateProfilBemRequest extends StoreProfilBemRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        $profil = $this->route('profil');

        return $actor !== null
            && $profil instanceof ProfilBem
            && Gate::forUser($actor)->allows('update', $profil);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'remove_media' => ['nullable', 'boolean'],
        ]);
    }
}
