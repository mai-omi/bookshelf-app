<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'password' => $this->passwordRules(),
        ], $this->messages())->validate();

        try {
            return User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => Hash::make($input['password']),
            ]);
        } catch (QueryException $e) {
            // 2件のリクエストがほぼ同時に届いた場合、上のバリデーション通過直後に競合して
            // DBのUNIQUE制約違反になることがある。その場合もフレンドリーなメッセージに変換する。
            if ($e->getCode() === '23000') {
                throw ValidationException::withMessages([
                    'email' => $this->messages()['email.unique'],
                ]);
            }

            throw $e;
        }
    }

    /**
     * Custom validation messages for the registration form.
     *
     * 会員登録・ログインのみ「お名前を入力してください」の形式でメッセージを統一する
     * （他画面の「〜は必須です。」とは文言を分ける）。
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'name.required' => 'お名前を入力してください',
            'email.required' => 'メールアドレスを入力してください',
            'email.email' => 'メールアドレスの形式で入力してください',
            'email.unique' => 'このメールアドレスは既に登録されています',
            'password.required' => 'パスワードを入力してください',
            'password.min' => 'パスワードは8文字以上で入力してください',
            'password.confirmed' => 'パスワード（確認用）が一致しません',
        ];
    }
}
