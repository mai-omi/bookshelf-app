> この設計書は、この機能を実装した時点の記録です。このあとは更新していません。

# ジャンル一覧画面 設計書

[GitHub Issue #9](https://github.com/mai-omi/bookshelf-app/issues/9) の内容をもとにまとめた設計書。
実装コードはまだ書かない。設計レビュー用のドキュメント。

## 概要

ログイン中のユーザーが、登録済みのジャンルを一覧で確認し、登録・編集・削除を行うための画面。
ジャンル管理機能群（#9〜#12）の起点となる画面で、`genres`・`books`・中間テーブル`book_genre`は
[#3](https://github.com/mai-omi/bookshelf-app/issues/3)の時点ですでに作成済みのため、本Issueでは
新規テーブルを作らない。

- `GET /genres`: ログイン中のユーザーが、各ジャンルに紐づく書籍数つきでジャンル一覧を表示する
  （本Issueで新規実装）。
- `GET /genres/{genre}`: ジャンル名を押すとジャンル詳細画面に遷移する（画面本体の実装は
  [#10](https://github.com/mai-omi/bookshelf-app/issues/10)の範囲。本Issueでは、一覧からの
  リンクとルーティングが成立することのみを扱う）。
- `GET /genres/create`: 「ジャンルを登録」ボタンを押すとジャンル登録画面に遷移する（登録フォームの
  保存処理本体の実装は[#11](https://github.com/mai-omi/bookshelf-app/issues/11)の範囲。本Issueでは
  画面遷移のみを扱う）。
- `GET /genres/{genre}/edit`: 各ジャンルの「編集」ボタンを押すとジャンル編集画面に遷移する
  （更新処理本体の実装は[#12](https://github.com/mai-omi/bookshelf-app/issues/12)の範囲。
  本Issueでは画面遷移のみを扱う）。
- `DELETE /genres/{genre}`: 各ジャンルの「削除」ボタンを押すとジャンルを削除する（本Issueで
  新規実装）。書籍が紐付いている場合は削除を行わず、エラーメッセージを表示する。

なお、提供済みBladeテンプレート（`genres/create.blade.php`・`genres/edit.blade.php`）は
`route('genres.store')`・`route('genres.update', $genre)`をそれぞれ参照しているため、
本Issueの時点でルート名自体は登録するが、保存・更新処理の中身（バリデーション含む）は実装せず、
呼び出された場合は`abort(501)`とする（#11・#12で実装する）。

## 受け入れ条件

- ログイン中のユーザーが`GET /genres`にアクセスすると、登録済みのジャンルが一覧表示され、
  各ジャンルに紐づく書籍数が表示される。
- 未ログインで`GET /genres`にアクセスすると`/login`にリダイレクトされる。
- ジャンルが1件も登録されていない場合は、「ジャンルが登録されていません。」のようなメッセージを
  表示する（一覧がエラーにならないこと）。
- ジャンル名を押すと`GET /genres/{genre}`（ジャンル詳細画面）に遷移する。
- 「ジャンルを登録」ボタンを押すと、`GET /genres/create`（ジャンル登録画面）に遷移する。
- 各ジャンルの「編集」ボタンを押すと、`GET /genres/{genre}/edit`（ジャンル編集画面）に遷移する。
- 各ジャンルの「削除」ボタンを押すと、`DELETE /genres/{genre}`が実行される。
  - そのジャンルに紐づく書籍が1件もない場合は削除され、「ジャンルを削除しました。」のような
    メッセージとともに一覧に戻る。
  - そのジャンルに紐づく書籍が1件以上ある場合は削除されず、「このジャンルには書籍が
    紐付いているため削除できません。」のようなメッセージとともに一覧に戻る。
- `GET /genres/create`・`GET /genres/{genre}/edit`も未ログインの場合は`/login`にリダイレクトされる。

## 変えないもの

- **提供済みBladeテンプレート**: `resources/views/genres/index.blade.php`
  （および遷移先の`create.blade.php`・`edit.blade.php`・`show.blade.php`）はそのまま使用する。
- **URL／HTTPメソッド**: `GET /genres`・`GET /genres/{genre}`・`GET /genres/create`・
  `GET /genres/{genre}/edit`・`DELETE /genres/{genre}`は固定とし、変更しない。
- **既存テーブル・リレーション**: `genres`・`books`・`book_genre`（#3で作成済み）、
  `Genre::books()`・`Book::genres()`の多対多リレーションをそのまま使用する。
- **`book_genre`の外部キー制約**: マイグレーションで設定済みの`cascadeOnDelete()`は変更しない。
  「紐づく書籍がある場合は削除を拒否する」というビジネスルールは、DB制約ではなくアプリ層
  （`GenreController@destroy`）側で`$genre->books()->count()`を確認することで実現する。
- **認可**: ジャンルには`books`のような作成者（`created_by`）の概念がなく、Policyは使用しない。
  `auth`ミドルウェアのみで保護し、ログイン済みであれば誰でも全ジャンルを編集・削除できる
  （基本機能設計書の方針を踏襲）。
- **本Issueで作らないもの**: ジャンル詳細画面の表示内容（#10）、ジャンル登録フォームの保存処理・
  バリデーション（#11）、ジャンル編集フォームの更新処理・バリデーション（#12）は、本Issueでは
  実装しない。

## 増えるテーブル

本Issueによる新規テーブルの追加はない。既存の`genres`・`books`・`book_genre`テーブル
（[#3](https://github.com/mai-omi/bookshelf-app/issues/3)で作成済み、変更なし）をそのまま使用する。

```mermaid
erDiagram
    books ||--o{ book_genre : "book_id"
    genres ||--o{ book_genre : "genre_id"

    books {
        bigint id PK
        varchar title
        varchar author
        varchar isbn UK
    }
    genres {
        bigint id PK
        varchar name UK
    }
    book_genre {
        bigint book_id PK, FK
        bigint genre_id PK, FK
    }
```

## 増える画面

| # | 画面名 | URL / メソッド | 認証 | 本Issueでの実装範囲 |
|---|--------|------------------|------|------|
| 1 | ジャンル一覧画面 | `GET /genres` | 要認証 | 新規実装（一覧表示・書籍数表示・削除） |
| 2 | ジャンル詳細画面 | `GET /genres/{genre}` | 要認証 | ルーティングと遷移のみ。画面本体は#10で実装 |
| 3 | ジャンル登録画面 | `GET /genres/create`, `POST /genres` | 要認証 | GETの遷移のみ実装。POST（保存）は#11で実装 |
| 4 | ジャンル編集画面 | `GET /genres/{genre}/edit`, `PUT /genres/{genre}` | 要認証 | GETの遷移のみ実装。PUT（更新）は#12で実装 |

## 入力チェックとメッセージ一覧

一覧画面自体にはユーザーが入力するフォームがないため、バリデーションルールはない。
本Issueで扱う入力に類する挙動は、次の認可チェックと削除時のビジネスルールチェックのみ。

| 項目 | ルール | 挙動 |
|---|---|---|
| `GET /genres`・`GET /genres/create`・`GET /genres/{genre}/edit`・`GET /genres/{genre}`へのアクセス | `auth`ミドルウェア | 未ログイン時は`/login`にリダイレクトする（エラーメッセージの表示はしない）。 |
| `DELETE /genres/{genre}` | `$genre->books()->count() === 0` | 紐づく書籍がなければ削除し、セッションフラッシュ`success`に「ジャンルを削除しました。」を設定して`/genres`にリダイレクトする。 |
| `DELETE /genres/{genre}` | `$genre->books()->count() > 0` | 削除を行わず、セッションフラッシュ`error`に「このジャンルには書籍が紐付いているため削除できません。」を設定して`/genres`にリダイレクトする。 |

## テスト観点

- ジャンル一覧の正常系: ジャンルを複数件登録した状態で`GET /genres`にアクセスし、
  ジャンル名が表示されることを検証する。
- 書籍数の表示: 書籍が紐付いているジャンルと紐付いていないジャンルの双方で、一覧に表示される
  書籍数（`○冊`）が実際の紐付き件数と一致することを検証する。
- 空の一覧: ジャンルが0件の状態でアクセスし、一覧がエラーにならず「ジャンルが登録されていません。」
  等の文言が表示されることを検証する。
- 未ログインアクセス: 未ログインの状態で`GET /genres`にアクセスすると`/login`にリダイレクトされる
  ことを検証する。
- ジャンル詳細への遷移: 一覧のジャンル名のリンク先が`GET /genres/{genre}`になっていること、
  実際にアクセスして200が返る（ルーティングが成立している）ことを検証する。
- ジャンル登録・編集画面への遷移（認可分岐）:
  - ログイン済みユーザーが`GET /genres/create`・`GET /genres/{genre}/edit`にアクセスすると
    200で表示されることを検証する。
  - 未ログインユーザーがそれぞれにアクセスすると`/login`にリダイレクトされることを検証する。
- 削除（紐付きなし）: 書籍が1件も紐付いていないジャンルに対して`DELETE /genres/{genre}`を実行すると、
  ジャンルがDBから削除され、一覧からも消え、「ジャンルを削除しました。」が表示されることを
  `assertDatabaseMissing`等で検証する。
- 削除（紐付きあり）: 書籍が1件以上紐付いているジャンルに対して`DELETE /genres/{genre}`を実行すると、
  ジャンル・紐付き（`book_genre`）ともに削除されず、「このジャンルには書籍が紐付いているため
  削除できません。」が表示されることを`assertDatabaseHas`等で検証する。
- 未ログインでの削除: 未ログインの状態で`DELETE /genres/{genre}`を実行すると`/login`に
  リダイレクトされ、ジャンルが削除されないことを検証する。
