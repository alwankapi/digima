<?php

namespace App\Http\Requests;

use App\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MasterDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::SuperAdmin;
    }

    public function rules(): array
    {
        $category = (string) $this->route('category');
        $record = $this->route('record');
        $table = $category === 'content-types' ? 'content_types' : ($category === 'content-pillars' ? 'content_pillars' : ($category === 'platforms' ? 'platforms' : 'talents'));
        $nameRule = Rule::unique($table, 'name');
        if ($record !== null) {
            $nameRule->ignore($record->id);
        }
        if ($category === 'talents') {
            return ['name' => ['required', 'string', 'max:255', $nameRule->where('campus_id', $this->input('campus_id'))], 'campus_id' => ['required', 'integer', Rule::exists('campuses', 'id')]];
        }

        return ['name' => ['required', 'string', 'max:255', $nameRule]];
    }

    public function messages(): array
    {
        return ['name.required' => 'Nama wajib diisi.', 'name.unique' => 'Data dengan nama tersebut sudah ada.', 'campus_id.required' => 'Kampus wajib dipilih.'];
    }
}
