<?php

namespace App\Http\Requests\Settings;

use Illuminate\Validation\Rule;

class UserRequest extends PasswordRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => strtolower($this->input('email'))]);
        }

        // Satu daftar pilihan di form mencegah dua cakupan dipilih bersamaan.
        if ($this->input('branch_id') === 'all') {
            $this->merge(['all_branches' => true, 'branch_id' => null]);
        } else {
            $this->mergeIfMissing(['all_branches' => false]);
        }
    }

    public function rules(): array
    {
        $account = $this->route('account');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['bail', 'required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($account)],
            'role' => ['required', 'string', Rule::in(array_keys(config('access')))],
            'all_branches' => ['required', 'boolean'],
            'branch_id' => ['bail', 'present', 'nullable', 'prohibited_if:all_branches,1,true', 'integer', 'exists:branches,id'],
            ...($account ? [] : parent::rules()),
        ];
    }
}
