> この設計書は、この機能を実装した時点の記録です。このあとは更新していません。

# ジャンル詳細画面 設計書

[GitHub Issue #10](https://github.com/mai-omi/bookshelf-app/issues/10) の内容をもとにまとめた設計書。
実装コードはまだ書かない。設計レビュー用のドキュメント。

## 概要

ログイン中のユーザーが、特定のジャンルに紐づく書籍を一覧で確認するための画面。

- `GET /genres/{genre}`: ログイン中のユーザーが、ジャンル名と、そのジャンルに紐づく書籍を
  ページネーション（10件/ページ）で表示する。未認証時は`/login`にリダイレクトする。

ルーティング（`genres.show`という名前付きルート）・`auth`ミドルウェアによる保護・コントローラの
`show()`アクション・表示用Blade（`resources/views/genres/show.blade.php`）は、
[#9](https://github.com/mai-omi/bookshelf-app/issues/9)でジャンル一覧からの遷移を成立させる過程で
先行実装済み（N+1クエリ修正を含む）。本Issueでは、その実装が#10の受け入れ条件
（ページネーション件数・未認証時のリダイレクト）を満たしていることを設計面で確認し、
不足しているテスト観点を補う。新規のコード実装は原則発生しない想定。

## 受け入れ条件

- ログイン中のユーザーが`GET /genres/{genre}`にアクセスすると、該当ジャンルの名前と、
  そのジャンルに紐づく書籍が表示される。
- 紐づく書籍は10件/ページでページネーションされる（11件目以降は2ページ目に表示される）。
- 未ログインで`GET /genres/{genre}`にアクセスすると`/login`にリダイレクトされる。
- 紐づく書籍が1件もない場合は、一覧がエラーにならず「このジャンルの書籍はまだ登録されていません。」
  のようなメッセージを表示する。
- 存在しないジャンルIDで`GET /genres/{genre}`にアクセスすると404になる
  （Route Model Bindingの標準挙動。アプリ層での追加実装はしない）。

## 変えないもの

- **提供済みBladeテンプレート**: `resources/views/genres/show.blade.php`はそのまま使用する。
- **URL／HTTPメソッド**: `GET /genres/{genre}`（`genres.show`）は固定とし、変更しない。
- **既存テーブル・リレーション**: `genres`・`books`・`book_genre`（#3で作成済み）、
  `Genre::books()`・`Book::genres()`の多対多リレーションをそのまま使用する。本Issueによる
  テーブル・リレーションの追加変更はない。
- **既存のコントローラ実装**: `GenreController@show`（`$genre->books()->with('genres')->paginate(10)`、
  #9でN+1クエリ対策済み）はそのまま使用する。
- **認可**: ジャンルには作成者（`created_by`）の概念がなく、Policyは使用しない。
  `auth`ミドルウェアのみで保護し、ログイン済みであれば誰でも閲覧できる
  （基本機能設計書・[#9](https://github.com/mai-omi/bookshelf-app/issues/9)の方針を踏襲）。
- **本Issueで作らないもの**: ジャンル登録フォームの保存処理（#11）、ジャンル編集フォームの
  更新処理（#12）は、本Issueでは扱わない。

## 増えるテーブル

本Issueによる新規テーブルの追加・既存テーブルの変更はない。既存の`genres`・`books`・`book_genre`
テーブル（[#3](https://github.com/mai-omi/bookshelf-app/issues/3)で作成済み）をそのまま使用する。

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
| 1 | ジャンル詳細画面 | `GET /genres/{genre}` | 要認証 | #9で先行実装済みの表示内容が受け入れ条件を満たすことを確認。新規実装なし（想定） |

## 入力チェックとメッセージ一覧

詳細画面自体にはユーザーが入力するフォームがないため、バリデーションルールはない。
本Issueで扱う入力に類する挙動は、次の認可チェックと表示分岐のみ。

| 項目 | ルール | 挙動 |
|---|---|---|
| `GET /genres/{genre}`へのアクセス | `auth`ミドルウェア | 未ログイン時は`/login`にリダイレクトする（エラーメッセージの表示はしない）。 |
| `GET /genres/{genre}`へのアクセス | Route Model Binding | 存在しない`genre`のIDが指定された場合は404を返す。 |
| 紐づく書籍の表示 | `$genre->books()->with('genres')->paginate(10)` | 11件以上紐づく場合は10件/ページでページネーションされる。0件の場合は「このジャンルの書籍はまだ登録されていません。」を表示する。 |

## テスト観点

- 詳細画面の表示（正常系）: 書籍が紐づくジャンルに対して`GET /genres/{genre}`にアクセスし、
  ジャンル名と紐づく書籍のタイトルが表示されることを検証する。
- ページネーション: 同一ジャンルに書籍を11件紐づけた状態でアクセスし、1ページ目に表示される
  書籍が10件であること、ページネーションリンクが表示されることを検証する。
- 紐づく書籍が0件の場合: 書籍が紐づいていないジャンルに対してアクセスし、一覧がエラーに
  ならず「このジャンルの書籍はまだ登録されていません。」が表示されることを検証する。
- 未ログインアクセス: 未ログインの状態で`GET /genres/{genre}`にアクセスすると`/login`に
  リダイレクトされることを検証する（#9のテストには未ログイン時の`genres.show`個別の
  リダイレクト検証がないため、本Issueで追加する）。
- 存在しないジャンルへのアクセス: 存在しない`genre`のIDで`GET /genres/{genre}`にアクセスすると
  404が返ることを検証する。
- N+1クエリの回帰防止: #9で追加済みの`test_genre_detail_page_does_not_n_plus_one_query_each_books_genres`
  を維持し、本Issueの変更によって再びN+1が発生しないことを確認する。
