<?php

namespace App\Http\Requests\Admin;

use App\Models\AiProvider;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AiProviderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name', '')),
            'base_url' => trim((string) $this->input('base_url', '')),
            'model' => trim((string) $this->input('model', '')),
            'api_key' => trim((string) $this->input('api_key', '')),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var AiProvider|null $provider */
        $provider = $this->route('provider');
        $creating = ! $provider instanceof AiProvider;

        return [
            'name' => ['required', 'string', 'max:120'],
            'driver' => ['required', Rule::in(array_keys(AiProvider::DRIVERS))],
            'base_url' => ['nullable', 'url', 'max:255'],
            'model' => ['required', 'string', 'max:120'],
            // On update an empty field keeps the stored key.
            'api_key' => [$creating ? 'required' : 'nullable', 'string', 'max:500'],
            'temperature' => ['required', 'numeric', 'min:0', 'max:2'],
            'max_tokens' => ['required', 'integer', 'min:64', 'max:4096'],
            'timeout' => ['required', 'integer', 'min:5', 'max:60'],
            'priority' => ['required', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama provider wajib diisi.',
            'driver.required' => 'Jenis provider wajib dipilih.',
            'driver.in' => 'Jenis provider tidak dikenal.',
            'base_url.url' => 'Base URL harus berupa URL yang valid.',
            'model.required' => 'Nama model wajib diisi.',
            'api_key.required' => 'API key wajib diisi untuk provider baru.',
            'temperature.numeric' => 'Temperature harus berupa angka.',
            'temperature.max' => 'Temperature maksimal 2.',
            'max_tokens.min' => 'Max token minimal 64.',
            'max_tokens.max' => 'Max token maksimal 4096.',
            'timeout.min' => 'Timeout minimal 5 detik.',
            'timeout.max' => 'Timeout maksimal 60 detik.',
        ];
    }

    protected function passedValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }
}
