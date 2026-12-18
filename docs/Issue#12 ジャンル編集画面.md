> この設計書は、この機能を実装した時点の記録です。このあとは更新していません。

# ジャンル編集画面 設計書

[GitHub Issue #12](https://github.com/mai-omi/bookshelf-app/issues/12) の内容をもとにまとめた設計書。
実装コードはまだ書かない。設計レビュー用のドキュメント。

## 概要

ログイン中のユーザーが、既存のジャンルの名前を変更するための画面。

- `GET /genres/{genre}/edit`: ログイン中のユーザーが、現在のジャンル名を初期値として
  表示する編集フォームを表示する。未認証時は`/login`にリダイレクトする。
- `PUT /genres/{genre}`: 入力されたジャンル名をバリデーションし、通過すれば該当ジャンルの
  `name`を更新する。失敗時はバリデーションエラーを表示する。

ルーティング（`genres.edit`・`genres.update`という名前付きルート）・`auth`ミドルウェアによる
保護・編集フォームのBlade（`resources/views/genres/edit.blade.php`、現在のジャンル名を
`old('name', $genre->name)`で初期表示済み）・コントローラの`edit()`アクションは、
[#9](https://github.com/mai-omi/bookshelf-app/issues/9)でジャンル一覧からの遷移を成立させる
過程で先行実装済み。`update()`アクションは現状`abort(501)`のスタブになっており、本Issueで
更新処理を実装する。

## 受け入れ条件

- ログイン中のユーザーが`GET /genres/{genre}/edit`にアクセスすると、現在のジャンル名が
  初期値として入力された編集フォームが表示される。
- 未ログインで`GET /genres/{genre}/edit`にアクセスすると`/login`にリダイレクトされる。
- フォームでジャンル名を変更して「更新」ボタンを押す（`PUT /genres/{genre}`）と、
  バリデーションを通過した場合に該当ジャンルの`name`が更新される。
- 更新後はジャンル一覧画面（`genres.index`）にリダイレクトされ、「ジャンルを更新しました。」
  のような完了メッセージが表示される。
- ジャンル名が未入力の場合、または自分自身を除く他のジャンル名と重複する場合は、
  バリデーションエラーが表示され、更新されない。
  - 変更せずに同じ名前のまま「更新」を押した場合は、自分自身との重複になるため
    エラーにはならず、更新成功として扱う。
- 未ログインで`PUT /genres/{genre}`にアクセスすると`/login`にリダイレクトされ、
  更新されない。
- 存在しないジャンルIDで`GET /genres/{genre}/edit`・`PUT /genres/{genre}`に
  アクセスすると404になる（Route Model Bindingの標準挙動。アプリ層での追加実装はしない）。

## 変えないもの

- **提供済みBladeテンプレート**: `resources/views/genres/edit.blade.php`はそのまま使用する。
- **URL／HTTPメソッド**: `GET /genres/{genre}/edit`（`genres.edit`）・
  `PUT /genres/{genre}`（`genres.update`）は固定とし、変更しない。
- **既存テーブル**: `genres`テーブル（[#3](https://github.com/mai-omi/bookshelf-app/issues/3)で
  作成済み、`name`列に一意制約あり）をそのまま使用する。本Issueによるテーブル・カラムの
  追加変更はない。
- **既存のコントローラ実装**: `GenreController@edit`（ビューを返すだけの実装）はそのまま使用する。
- **認可**: ジャンルには作成者（`created_by`）の概念がなく、Policyは使用しない。`auth`
  ミドルウェアのみで保護し、ログイン済みであれば誰でも編集できる（基本機能設計書・
  [#9](https://github.com/mai-omi/bookshelf-app/issues/9)・
  [#11](https://github.com/mai-omi/bookshelf-app/issues/11)の方針を踏襲）。
- **本Issueで作らないもの**: ジャンル削除処理（`GenreController@destroy`）は
  [#9](https://github.com/mai-omi/bookshelf-app/issues/9)で実装済みのため、本Issueでは扱わない。

## 増えるテーブル

本Issueによる新規テーブルの追加・既存テーブルの変更はない。既存の`genres`テーブル
（[#3](https://github.com/mai-omi/bookshelf-app/issues/3)で作成済み）の既存レコードの
`name`列が更新されるのみ。

```mermaid
erDiagram
    genres {
        bigint id PK
        varchar name UK
    }
```

## 増える画面

| # | 画面名 | URL / メソッド | 認証 | 本Issueでの実装範囲 |
|---|--------|------------------|------|------|
| 1 | ジャンル編集画面 | `GET /genres/{genre}/edit` | 要認証 | #9で先行実装済み。新規実装なし |
| 2 | ジャンル更新処理 | `PUT /genres/{genre}` | 要認証 | `GenreController@update`の更新処理を実装（現状`abort(501)`） |

## 入力チェックとメッセージ一覧

| 項目 | ルール | メッセージ |
|---|---|---|
| ジャンル名（`name`） | 必須 | ジャンル名は必須です。 |
| ジャンル名（`name`） | 文字列・255文字以内 | ジャンル名は255文字以内で入力してください。 |
| ジャンル名（`name`） | 重複禁止（編集対象自身は除外して`genres.name`に対する`unique`） | このジャンル名は既に登録されています。 |
| `GET /genres/{genre}/edit`・`PUT /genres/{genre}`へのアクセス | `auth`ミドルウェア | 未ログイン時は`/login`にリダイレクトする（エラーメッセージの表示はしない）。 |
| `GET /genres/{genre}/edit`・`PUT /genres/{genre}`へのアクセス | Route Model Binding | 存在しない`genre`のIDが指定された場合は404を返す。 |

## テスト観点

- 編集画面の表示（正常系）: ログイン中のユーザーが`GET /genres/{genre}/edit`にアクセスすると、
  現在のジャンル名が入力済みのフォームが表示されることを検証する（#9で実装済みのテストを
  確認のうえ、初期値表示の検証を補う）。
- 未ログインアクセス（画面表示）: 未ログインの状態で`GET /genres/{genre}/edit`にアクセスすると
  `/login`にリダイレクトされることを検証する（#9で実装済みのテストを確認）。
- 更新成功（正常系）: ログイン中のユーザーがジャンル名を変更して`PUT /genres/{genre}`すると、
  該当ジャンルの`name`が更新され、ジャンル一覧画面にリダイレクトされ、
  「ジャンルを更新しました。」が表示されることを検証する。
- 同名のまま更新: ジャンル名を変更せず同じ値のまま`PUT /genres/{genre}`すると、
  自分自身との重複でエラーにならず、更新成功として扱われることを検証する。
- 未入力時のバリデーションエラー: ジャンル名を空のまま`PUT /genres/{genre}`すると、
  バリデーションエラーが表示され、`name`が変更されないことを検証する。
- 重複時のバリデーションエラー: 他の既存ジャンルと同じ名前で`PUT /genres/{genre}`すると、
  バリデーションエラーが表示され、`name`が変更されないことを検証する。
- 未ログインアクセス（更新処理）: 未ログインの状態で`PUT /genres/{genre}`にアクセスすると
  `/login`にリダイレクトされ、`name`が変更されないことを検証する。
- 存在しないジャンルへのアクセス: 存在しない`genre`のIDで`GET /genres/{genre}/edit`・
  `PUT /genres/{genre}`にアクセスすると404が返ることを検証する。
