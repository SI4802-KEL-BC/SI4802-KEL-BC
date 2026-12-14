<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** PBI-13: foto sampah dari pengguna yang login (kamera HP/laptop atau upload) untuk sesi aktif miliknya. */
class FotoPenggunaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // route memakai middleware auth; sesi dicari milik pengguna yang login
    }

    public function rules(): array
    {
        return ['foto' => FotoRequest::aturanFoto()];
    }

    public function messages(): array
    {
        return [
            'foto.required' => 'Pilih atau ambil foto sampah terlebih dahulu.',
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Foto harus berformat JPG atau PNG.',
            'foto.max' => 'Ukuran foto maksimal 5 MB.',
        ];
    }
}
