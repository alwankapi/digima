<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends StoreUserRequest
{
    public function rules(): array
    {
        /** @var User $managedUser */
        $managedUser = $this->route('user');
        $rules = $this->accountRules(['nullable', 'string', 'min:12', 'confirmed']);
        $rules['email'] = ['required', 'string', 'email', 'max:255', 'lowercase', Rule::unique('users')->ignore($managedUser->id)];

        return $rules;
    }
}
