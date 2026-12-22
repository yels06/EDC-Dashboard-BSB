<?php

namespace App\Http\Requests\Settings;

class StatusRequest extends SettingsRequest
{
    public function rules(): array
    {
        return ['is_active' => ['required', 'boolean']];
    }
}
