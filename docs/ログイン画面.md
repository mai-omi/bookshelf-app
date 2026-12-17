> この設計書は、この機能を実装した時点の記録です。このあとは更新していません。

# ログイン画面 設計書

[GitHub Issue #2](https://github.com/mai-omi/bookshelf-app/issues/2) の内容をもとにまとめた設計書。
実装コードはまだ書かない。設計レビュー用のドキュメント。

## 概要

ユーザーがメールアドレス・パスワードを入力してログインする画面。認証基盤には Laravel Fortify を使用し、
標準のログインフロー（`AttemptToAuthenticate`／`LoginResponse`）に乗せる。ログイン成功後は、未認証でアクセス
しようとしていたページがあればそこへ（`intended`）、なければ書籍一覧（`/`）へリダイレクトする。

- `GET /login`: 入力フォームを表示する
- `POST /login`: ログイン処理を行う
- `GET /register`: フォーム内の「会員登録」リンクから会員登録画面へ遷移する（別画面、本Issueの実装範囲外）

## 受け入れ条件

- `GET /login` で、メールアドレス・パスワードの入力フォームが表示される。
- 有効な内容で「ログイン」ボタンを押すと（`POST /login`）、ログインが完了する。
  - 直前に未認証でアクセスしようとした認証必須ページがあればそこへ、なければ書籍一覧画面（`/`）にリダイレクトされる（Fortify標準の`intended`挙動）。
- メール・パスワードが未入力、またはメール／パスワードの組み合わせが誤っている場合は、入力内容（パスワードを除く）を
  保持したまま同じフォームに戻り、エラーメッセージが表示される。
- ログイン成功時にフラッシュメッセージは表示しない（画面遷移のみで成功を表現する、Fortify標準の挙動に合わせる）。
- 「会員登録」ボタンを押すと `GET /register` で会員登録画面に遷移する。
- 既にログイン済みの状態で `GET /login` または `GET /register` にアクセスすると、書籍一覧画面（`/`）にリダイレクト
  される（`RedirectIfAuthenticated`ミドルウェア）。
- 認証処理は Laravel Fortify を使用すること。

## 変えないもの

- **usersテーブル**: シート12で提示済みの構成（`id`/`name`/`email`/`password`/`remember_token`/`timestamps`）から変更しない。
- **提供済みBladeテンプレート**: デザインUI・画面設計で示されたログインフォームの構成・入力項目（`resources/views/auth/login.blade.php`）はそのまま使用する。
- **URL／HTTPメソッド**: `GET/POST /login` は固定とし、変更しない。
- **認証基盤**: Laravel Fortify標準のログインフロー（`AttemptToAuthenticate`アクション・`LoginResponse`）を使用し、独自の認証処理を実装しない。
- **ログイン成功時のリダイレクト先**: Fortify標準の`intended`挙動（`config('fortify.home')` = `/`）をそのまま使用し、独自の`LoginResponse`は実装しない。

## 増えるテーブル

本機能による新規テーブルの追加はない。既存の `users` テーブル（Laravel標準、変更なし）をそのまま使用する。

```mermaid
erDiagram
    users {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
        timestamp email_verified_at
        varchar remember_token
    }
```

## 増える画面

| # | 画面名 | URL / メソッド | 認証 |
|---|--------|------------------|------|
| 1 | ログイン画面 | `GET /login`（表示）, `POST /login`（ログイン） | ゲストのみ |

## 入力チェックとメッセージ一覧

| 項目 | ルール | エラーメッセージ |
|---|---|---|
| email | `required\|string`（Fortify標準の`LoginRequest`） | メールアドレスを入力してください |
| password | `required\|string`（Fortify標準の`LoginRequest`） | パスワードを入力してください |
| メール／パスワードの組み合わせ不一致 | 認証失敗（`ThrottlesLogins`／`AttemptToAuthenticate`） | ログイン情報が登録されていません。（`lang/ja/auth.php`の`failed`） |
| ログイン試行回数超過 | レート制限（`EnsureLoginIsNotThrottled`） | ログイン試行回数が多すぎます。:seconds秒後に再度お試しください。（`lang/ja/auth.php`の`throttle`） |

- 会員登録・ログインのみ、必須エラーは「〜を入力してください」の形式（他画面の「〜は必須です。」とは文言を分ける）。
- メッセージは `lang/ja/validation.php`・`lang/ja/auth.php` と Fortify の `LoginRequest` 側の `messages()`（または対応するバリデーション定義）で定義する。
- パスワード自体の形式チェック（`min:8`等）はログイン時には行わない（会員登録時のみ）。入力されたパスワードが
  実際の値と一致するかどうかのみを認証処理側で判定する。

## テスト観点

- ログインの正常系: 有効なメール・パスワードでログインが成功し、認証状態になって `/` にリダイレクトされることを検証する。
- `intended`挙動: 未認証で認証必須ページ（例: `/favorites`）にアクセス→`/login`にリダイレクト→ログイン成功後、
  元のページ（`/favorites`）にリダイレクトされることを検証する。
- バリデーションエラー: email/passwordが未入力の場合にエラーメッセージが表示され、入力内容（emailのみ）が保持されることを検証する。
- 認証エラー: 登録されていないメールアドレス、または誤ったパスワードでログインを試みた場合、ログインが失敗し
  エラーメッセージが表示されることを検証する（セッションが認証済みにならないことも確認する）。
- フラッシュメッセージが表示されないこと（画面遷移のみ）を確認する。
- ログイン済みユーザーが `GET /login` または `GET /register` にアクセスすると `/` にリダイレクトされること
  （`RedirectIfAuthenticated`）を検証する。
- 「会員登録」リンクから `GET /register` に正しく遷移することを検証する。
