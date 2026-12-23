<?php

namespace App\Http\Requests\Settings;

use Illuminate\Validation\Rule;

class FilterUsersRequest extends SettingsRequest
{
    protected $redirectRoute = 'pengaturan';

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:80'],
            'role' => ['nullable', 'string', Rule::in(array_keys(config('access')))],
            'status' => ['nullable', 'in:aktif,nonaktif'],
        ];
    }
}
