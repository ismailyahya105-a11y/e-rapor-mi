<?php

namespace App\Http\Requests\Wali;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AiChatMessageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isWali() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'min:3', 'max:1000'],
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'message.required' => 'Pertanyaan wajib diisi.',
            'message.min' => 'Pertanyaan minimal 3 karakter.',
            'message.max' => 'Pertanyaan maksimal 1.000 karakter.',
            'student_id.exists' => 'Data siswa tidak ditemukan dalam sistem.',
            'semester_id.exists' => 'Data semester tidak ditemukan dalam sistem.',
        ];
    }
}
