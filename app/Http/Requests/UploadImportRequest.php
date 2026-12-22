<?php

namespace App\Http\Requests;

use App\Services\AuditLog;
use Closure;
use finfo;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class UploadImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('imports.create') ?? false;
    }

    public function rules(): array
    {
        $file = $this->file('file');
        $csv = $file instanceof UploadedFile && strtolower($file->getClientOriginalExtension()) === 'csv';
        $sheets = config('imports.sheets');
        $source = $this->input('source');

        return [
            'source' => ['bail', 'required', 'string', Rule::in(array_keys($sheets))],
            'sheet' => [
                Rule::excludeIf(! $csv), 'bail', 'required', 'string',
                Rule::in(is_string($source) ? ($sheets[$source] ?? []) : []),
            ],
            'file' => [
                'bail', 'required', 'file', 'max:'.config('imports.max_kb'), 'extensions:csv,xlsx',
                function (string $name, UploadedFile $file, Closure $fail) use ($csv): void {
                    // SpreadsheetSource kemudian memeriksa isi CSV atau struktur arsip XLSX.
                    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file->getPathname());
                    $allowed = $csv
                        ? ['text/plain', 'text/csv', 'application/csv']
                        : ['application/zip', 'application/x-zip-compressed', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
                    if (! in_array($mime, $allowed, true)) {
                        $fail('Isi berkas tidak sesuai dengan format '.($csv ? 'CSV teks UTF-8.' : 'XLSX.'));
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'source.*' => 'Pilih jenis data master mesin atau transaksi.',
            'sheet.required' => 'Pilih jenis mesin atau kanal untuk berkas CSV.',
            'sheet.*' => 'Jenis mesin atau kanal CSV tidak sesuai dengan jenis data.',
            'file.required' => 'Pilih berkas yang akan diimpor.',
            'file.uploaded' => 'Unggahan gagal. Periksa ukuran berkas dan batas unggahan server.',
            'file.max' => 'Ukuran berkas maksimal :max KiB.',
            'file.file' => 'Unggah satu berkas CSV atau XLSX.',
            'file.extensions' => 'Gunakan ekstensi .csv atau .xlsx.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        AuditLog::record('import.upload', $this->user()->id, result: 'failed');

        parent::failedValidation($validator);
    }
}
