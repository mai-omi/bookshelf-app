<?php

namespace App\Http\Requests;

use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;

class LoginRequest extends FortifyLoginRequest
{
    /**
     * Custom validation messages for the login form.
     *
     * 会員登録・ログインのみ「メールアドレスを入力してください」の形式でメッセージを統一する
     * （他画面の「〜は必須です。」とは文言を分ける）。
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            Fortify::username().'.required' => 'メールアドレスを入力してください',
            'password.required' => 'パスワードを入力してください',
        ];
    }
}
