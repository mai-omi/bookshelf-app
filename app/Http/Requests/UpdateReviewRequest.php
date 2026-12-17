<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateReviewRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('review'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => '評価は1〜5の範囲で選択してください。',
            'rating.integer' => '評価は1〜5の範囲で選択してください。',
            'rating.min' => '評価は1〜5の範囲で選択してください。',
            'rating.max' => '評価は1〜5の範囲で選択してください。',
            'comment.required' => 'コメントは必須です。',
            'comment.max' => 'コメントは1000文字以内で入力してください。',
        ];
    }
}
