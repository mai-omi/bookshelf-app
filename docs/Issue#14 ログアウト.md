> この設計書は、この機能を実装した時点の記録です。このあとは更新していません。

# ログアウト 設計書

[GitHub Issue #14](https://github.com/mai-omi/bookshelf-app/issues/14) の内容をもとにまとめた設計書。
実装コードはまだ書かない。設計レビュー用のドキュメント。

## 概要

ログイン中のユーザーが、ヘッダーの「ログアウト」ボタンから認証状態を終了するための機能。

- `POST /logout`: 認証ガードからログアウトし、セッションを破棄したうえでログイン画面
  （`/login`）にリダイレクトする。

この`POST /logout`（`logout`という名前付きルート）は、認証基盤に使用している
Laravel Fortifyが標準で提供するルート・コントローラ（`Laravel\Fortify\Http\Controllers\
AuthenticatedSessionController@destroy`）であり、`auth`ミドルウェアによる保護も含めて
既に用意されている。ヘッダーのドロップダウンメニュー内の「ログアウト」リンク・
フォーム（`@csrf`付き、`resources/views/layouts/navigation.blade.php`）も先行して
実装済みで、`route('logout')`へ`POST`する作りになっている。

一方で、Fortify標準の`destroy()`処理は最終的に`LogoutResponse`（Fortifyが用意する既定の
レスポンスクラス）を返し、これは`Fortify::redirects('logout', '/')`、すなわち
`config('fortify.redirects.logout')`が未設定の場合は固定で`/`（書籍一覧画面）に
リダイレクトする。これは本Issueの受け入れ条件「ログイン画面にリダイレクトされる」とは
異なる。したがって本Issueでの実装範囲は、**ログアウト後のリダイレクト先を`/login`に
変更する設定を追加することのみ**であり、ルーティング・コントローラ・ビュー（ログアウト
ボタン）は新規実装しない。

## 受け入れ条件

- ログイン中のユーザーがヘッダーの「ログアウト」ボタンを押す（`POST /logout`）と、
  認証ガードからログアウトされ、以後`Auth::check()`が`false`になる。
- 上記と同時にセッションが破棄される（`$request->session()->invalidate()`・
  `regenerateToken()`。Fortify標準の既存動作で、本Issueでは変更しない）。
- ログアウト処理が完了すると、`/`（書籍一覧画面）ではなく**ログイン画面
  （`/login`）**にリダイレクトされる。
- ログアウト後に、認証が必要な画面（例：`/books/create`）へ直接アクセスすると
  `/login`にリダイレクトされる（ログアウトが実際に効いており、再ログインが必要に
  なっていることの確認）。
- 未ログイン状態で`POST /logout`に直接アクセスすると、`auth`ミドルウェアにより
  `/login`にリダイレクトされる（Fortify標準の既存動作。本Issueで新たな認可処理は
  追加しない）。

## 変えないもの

- **ルーティング**: `POST /logout`（`logout`という名前付きルート）はFortifyが
  `vendor/laravel/fortify/routes/routes.php`で登録済みのものをそのまま使用する。
  独自のルート定義は追加しない。
- **コントローラ**: `Laravel\Fortify\Http\Controllers\AuthenticatedSessionController@destroy`
  をそのまま使用する。独自のコントローラは作成しない。
- **ログアウトのロジック本体**: 認証ガードの`logout()`呼び出し・セッションの
  `invalidate()`・`regenerateToken()`はFortify標準の実装のまま変更しない。
- **提供済みBladeテンプレート**: ヘッダーのドロップダウンメニュー内の「ログアウト」
  リンク・フォーム（`resources/views/layouts/navigation.blade.php`、`@csrf`付きで
  `route('logout')`へ`POST`する作り）はそのまま使用する。
- **認可**: `logout`ルートには既にFortifyによって`auth`ミドルウェアが付与されている
  （`config('fortify.auth_middleware', 'auth')`）。本Issueで追加の認可処理は設けない。
- **他の認証機能への影響なし**: 会員登録・ログイン・パスワードリセット等、他のFortify
  機能の設定・挙動は変更しない。

## 増えるテーブル

本Issueによる新規テーブルの追加・既存テーブルの変更はない。ログアウト処理は
データベースへの書き込みを行わず、認証セッション（`sessions`テーブルまたは
設定されたセッションドライバ）とログインガードの状態のみを操作する。
参考として、認証の主体となる既存の`users`テーブル（要件シート シート12で
提示済み）の構成のみ示す。

```mermaid
erDiagram
    users {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
    }
```

## 増える画面

| # | 画面名 | URL / メソッド | 認証 | 本Issueでの実装範囲 |
|---|--------|------------------|------|------|
| 1 | ログアウト処理 | `POST /logout`（`logout`） | 要認証 | Fortify標準のルート・コントローラ・ログアウトボタンはすべて提供済み。本Issueでは、ログアウト後のリダイレクト先を`/`から`/login`に変更する設定（`config/fortify.php`の`redirects.logout`、またはそれに相当する`LogoutResponse`の差し替え）のみを追加する |

## 入力チェックとメッセージ一覧

本機能はフォーム入力を伴わないため、バリデーション対象の項目はない。
アクセス制御とリダイレクト先に関する規則のみ整理する。

| 項目 | ルール | メッセージ／挙動 |
|---|---|---|
| `POST /logout`へのアクセス | `auth`ミドルウェア（Fortify標準） | 未ログイン時は`/login`にリダイレクトする（エラーメッセージの表示はしない）。 |
| `POST /logout`へのアクセス | CSRFトークン（`@csrf`、Fortify標準） | トークン不一致の場合はLaravel標準の419エラーになる（本Issueで独自のハンドリングは追加しない）。 |
| ログアウト成功後のリダイレクト先 | `/login`に固定する（本Issueで変更する設定） | 完了メッセージの表示はしない（要件シートに完了メッセージの指定なし）。 |

## テスト観点

- ログアウト成功（正常系）: ログイン中のユーザーが`POST /logout`にアクセスすると、
  `/login`にリダイレクトされることを検証する。
- 認証状態の破棄: ログアウト後、`Auth::check()`が`false`になっている
  （またはレスポンス側で認証が外れている）ことを検証する。
- セッション破棄後の保護ページアクセス: ログアウト後に認証必須のページ
  （例：`/books/create`）へアクセスすると`/login`にリダイレクトされることを検証する。
- 未ログインアクセス: 未ログインの状態で`POST /logout`にアクセスすると、
  `/login`にリダイレクトされることを検証する（セッションが元々ないため、実質的に
  `auth`ミドルウェアの標準挙動の確認）。
- 回帰確認: 本Issueの変更（リダイレクト先の設定変更）が、ログイン・会員登録など
  他のFortify機能のリダイレクト挙動に影響を与えていないことを確認する。
