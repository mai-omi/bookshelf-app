> この設計書は、この機能を実装した時点の記録です。このあとは更新していません。

# 会員登録画面 設計書

[GitHub Issue #1](https://github.com/mai-omi/bookshelf-app/issues/1) の内容をもとにまとめた設計書。
実装コードはまだ書かない。設計レビュー用のドキュメント。

## 概要

ユーザーが名前・メールアドレス・パスワードを入力して新規登録する画面。認証基盤には Laravel Fortify を使用し、
標準の会員登録フロー（`CreateNewUser`）に乗せる。登録成功後はログイン状態のまま書籍一覧へ遷移する。

- `GET /register`: 入力フォームを表示する
- `POST /register`: 登録処理を行う
- `GET /login`: フォーム内の「ログイン」リンクからログイン画面へ遷移する（別画面、本Issueの実装範囲外）

## 受け入れ条件

- `GET /register` で、名前・メール・パスワード・パスワード確認の入力フォームが表示される。
- 有効な内容で「登録」ボタンを押すと（`POST /register`）、ユーザーが作成され、**ログイン状態のまま** 書籍一覧画面（`/`）にリダイレクトされる。
- バリデーションエラー時は、入力内容を保持したまま同じフォームに戻り、エラーメッセージが表示される。
- 登録成功時にフラッシュメッセージは表示しない（画面遷移のみで成功を表現する、Fortify標準の挙動に合わせる）。
- 「ログイン」ボタンを押すと `GET /login` でログイン画面に遷移する。
- 認証処理は Laravel Fortify を使用すること。

## 変えないもの

- **usersテーブル**: シート12で提示済みの構成（`id`/`name`/`email`/`password`/`remember_token`/`timestamps`）から変更しない。
- **提供済みBladeテンプレート**: デザインUI・画面設計で示された会員登録フォームの構成・入力項目はそのまま使用する。
- **URL／HTTPメソッド**: `GET/POST /register` は固定とし、変更しない。
- **認証基盤**: Laravel Fortify標準の登録フロー（`CreateNewUser`アクション）を使用し、独自の認証処理を実装しない。
- **二要素認証関連**: Fortifyが生成する `two_factor_*` 系マイグレーション・カラムは本案件では使用しない（削除してよい）。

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
| 1 | 会員登録画面 | `GET /register`（表示）, `POST /register`（登録） | ゲストのみ |

## 入力チェックとメッセージ一覧

| 項目 | ルール | エラーメッセージ |
|---|---|---|
| name | `required\|string\|max:255` | お名前を入力してください |
| email | `required\|email\|max:255\|unique:users,email` | メールアドレスを入力してください／このメールアドレスは既に登録されています |
| password | `required\|min:8\|confirmed`（Fortify標準） | パスワードは8文字以上で入力してください／パスワード（確認用）が一致しません |

- 会員登録・ログインのみ、必須エラーは「お名前を入力してください」の形式（他画面の「〜は必須です。」とは文言を分ける）。
- メッセージは `lang/ja/validation.php` と Fortify の `CreateNewUser` アクション側の `messages()`（または対応するバリデーション定義）で定義する。

## テスト観点

- 会員登録の正常系: 有効な入力で登録が成功し、ユーザーが作成され、ログイン状態のまま `/` にリダイレクトされることを検証する（`assertDatabaseHas('users', ...)` 等）。
- バリデーションエラー: name/email/password が未入力、email形式不正、email重複、password不一致・8文字未満の各ケースでエラーメッセージが表示され、入力内容が保持されることを検証する。
- フラッシュメッセージが表示されないこと（画面遷移のみ）を確認する。
- ログイン済みユーザーが `GET /register` にアクセスすると `/` にリダイレクトされること（`RedirectIfAuthenticated`）を検証する。
- 「ログイン」リンクから `GET /login` に正しく遷移することを検証する。
