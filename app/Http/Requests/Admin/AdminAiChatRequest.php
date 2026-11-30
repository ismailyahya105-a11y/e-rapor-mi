<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AdminAiChatRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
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
            'school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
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
            'school_class_id.exists' => 'Data kelas yang dipilih tidak valid.',
            'semester_id.exists' => 'Data semester yang dipilih tidak valid.',
            'student_id.exists' => 'Data siswa yang dipilih tidak valid.',
        ];
    }
}
