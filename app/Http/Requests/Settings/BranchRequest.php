<?php

namespace App\Http\Requests\Settings;

use App\Models\Branch;
use Closure;

class BranchRequest extends SettingsRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => strtoupper($this->input('code'))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'code' => [
                'bail', 'required', 'string', 'max:32', 'regex:/\A[A-Z0-9._-]+\z/',
                function (string $attribute, string $code, Closure $fail) {
                    $branch = $this->route('branch');
                    if (Branch::whereRaw('UPPER(code) = ?', [$code])
                        ->when($branch, fn ($query) => $query->whereKeyNot($branch->id))->exists()) {
                        $fail('Kode cabang sudah dipakai.');
                    }
                },
            ],
        ];
    }
}
