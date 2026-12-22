<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // PATCH boleh mengirim sebagian field; POST dan PUT wajib menyertakan judul.
        $title = $this->isMethod('PATCH') ? ['sometimes', 'required'] : ['required'];

        return [
            'external_id' => ['nullable', 'string', 'regex:#^/works/OL\d+W$#', 'max:50', Rule::unique('books')->ignore($this->route('book'))],
            'title' => [...$title, 'string', 'max:500'],
            'author_name' => ['nullable', 'string', 'max:500'],
            'first_publish_year' => ['nullable', 'integer', 'min:1', 'max:'.(now()->year + 1)],
            // Toleransi 5 menit untuk selisih jam antarperangkat. Tanpa batas ini,
            // tanggal jauh di masa depan akan mengunci buku dari sinkronisasi.
            'synced_at' => ['nullable', 'date', 'before_or_equal:'.now()->addMinutes(5)->toIso8601String()],
        ];
    }

    public function attributes(): array
    {
        return [
            'external_id' => 'ID Open Library',
            'title' => 'judul',
            'author_name' => 'penulis',
            'first_publish_year' => 'tahun terbit pertama',
        ];
    }

    public function messages(): array
    {
        return ['external_id.regex' => 'ID Open Library harus berformat /works/OL123W.'];
    }
}
