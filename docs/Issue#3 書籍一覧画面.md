> この設計書は、この機能を実装した時点の記録です。このあとは更新していません。

# 書籍一覧画面（トップ） 設計書

[GitHub Issue #3](https://github.com/mai-omi/bookshelf-app/issues/3) の内容をもとにまとめた設計書。
実装コードはまだ書かない。設計レビュー用のドキュメント。

## 概要

登録済みの書籍を一覧表示するトップ画面。ゲスト（未ログイン）でも閲覧可能。各書籍カードには
タイトル・著者・ジャンルを表示し、10件/ページでページネーションする。

- `GET /` ・ `GET /books`: 書籍一覧を表示する（同じ一覧を2つのURLで表示する）
- `GET /books/{book}`: 書籍タイトルを押すと書籍詳細画面に遷移する（詳細画面本体の実装は
  [#4](https://github.com/mai-omi/bookshelf-app/issues/4) の範囲。本Issueでは、一覧からのリンクと
  ルーティングが成立することのみを扱う）
- `GET /books/create`: 「書籍を登録」ボタンを押すと、認証済みなら書籍登録画面へ、未認証なら
  `/login` にリダイレクトする（登録フォームの保存処理本体の実装は
  [#5](https://github.com/mai-omi/bookshelf-app/issues/5) の範囲。本Issueでは、認可によるページ
  遷移の分岐のみを扱う）

本Issueで新たに `books` ・ `genres` ・ 中間テーブル `book_genre` を作成する（書籍一覧にジャンルを
表示するために必要なため）。レビュー・お気に入り・いいねに関するテーブル（`reviews` /
`favorites` / `review_likes`）は、それぞれ対応するIssue（#7・#8）で追加するため、本Issueでは
作成しない。そのため、書籍カードの平均評価表示は本Issueの時点ではデータが存在せず非表示になる。

## 受け入れ条件

- `GET /` または `GET /books` で、登録済みの書籍が一覧表示される。
- 一覧は10件/ページでページネーションされる（11件目以降は2ページ目に表示される）。
- 各書籍カードに、タイトル・著者・紐づくジャンルが表示される。
- 書籍が1件も登録されていない場合は、「書籍が登録されていません。」のようなメッセージを表示する
  （一覧がエラーにならないこと）。
- 未ログイン（ゲスト）の状態でも `GET /` ・ `GET /books` にアクセスでき、一覧が表示される。
- 書籍タイトルを押すと `GET /books/{book}` に遷移する。
- 「書籍を登録」ボタンを押すと、
  - ログイン済みであれば `GET /books/create`（書籍登録画面）に遷移する。
  - 未ログインであれば `/login` にリダイレクトされる。

## 変えないもの

- **提供済みBladeテンプレート**: デザインUI・画面設計で示された一覧画面の構成
  （`resources/views/books/index.blade.php`、カードレイアウト・ページネーション表示箇所）は
  そのまま使用する。
- **URL／HTTPメソッド**: `GET /`・`GET /books`・`GET /books/{book}`・`GET /books/create` は固定とし、
  変更しない。
- **1ページあたりの件数**: 要件シートの「10件/ページ」を変更しない（Laravel標準の
  `paginate(10)`を使用）。
- **Laravel規約**: テーブル名はsnake_caseの複数形、主キーは`id`、外部キー制約＋
  `cascadeOnDelete()`、`$table->timestamps()`を踏襲する（基本機能設計書の方針を踏襲）。
- **本Issueで作らないもの**: 書籍詳細画面のレビュー・お気に入り・いいね機能そのもの（#4・#7・#8）、
  書籍登録フォームの保存処理（#5）、ジャンル管理機能（#9〜#12）は、本Issueでは実装しない。

## 増えるテーブル

書籍一覧にタイトル・著者・ジャンルを表示するために必要な3テーブルを新設する
（根拠: シート11データ要件・シート12テーブル仕様書）。

| No. | テーブル | 補足 |
|---|---|---|
| 1 | `books` | 書籍情報。`isbn`はUNIQUE（FKではない）。`created_by`は`users.id`へのFK。 |
| 2 | `genres` | ジャンルマスタ。`name`はUNIQUE。 |
| 3 | `book_genre` | 書籍×ジャンルの中間テーブル。複合主キー（`book_id`,`genre_id`）、id列なし。 |

外部キーはすべて `cascadeOnDelete()`。`reviews`・`favorites`・`review_likes`テーブルは本Issueでは
作成しない（該当機能のIssueで追加する）。

```mermaid
erDiagram
    users ||--o{ books : "created_by"
    books ||--o{ book_genre : "book_id"
    genres ||--o{ book_genre : "genre_id"

    users {
        bigint id PK
        varchar name
        varchar email UK
    }
    books {
        bigint id PK
        varchar title
        varchar author
        varchar isbn UK
        date published_date
        text description
        varchar image_url
        bigint created_by FK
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
| 1 | 書籍一覧画面（トップ） | `GET /`, `GET /books` | ゲスト可 | 一覧表示・ページネーション・ジャンル表示を実装 |
| 2 | 書籍詳細画面 | `GET /books/{book}` | ゲスト可 | ルーティングと遷移のみ。画面本体は#4で実装 |
| 3 | 書籍登録画面 | `GET /books/create` | 要認証 | 認可による遷移分岐のみ。保存処理は#5で実装 |

## 入力チェックとメッセージ一覧

本画面自体（一覧表示）にはユーザーが入力するフォームがないため、バリデーションルールはない。
本Issueで扱う入力に類する挙動は、次の認可チェックのみ。

| 項目 | ルール | 挙動 |
|---|---|---|
| `GET /books/create` へのアクセス | `auth`ミドルウェア | 未ログイン時は`/login`にリダイレクトする（エラーメッセージの表示はしない）。 |

## テスト観点

- 書籍一覧の正常系: 書籍を複数件登録した状態で`GET /`・`GET /books`にアクセスし、タイトル・著者・
  ジャンルが表示されることを検証する。
- ページネーション: 11件以上の書籍を登録し、1ページ目に10件、2ページ目に残りが表示されることを
  `assertSeeInOrder`等で検証する。
- 空の一覧: 書籍が0件の状態でアクセスし、一覧がエラーにならず「書籍が登録されていません。」等の
  文言が表示されることを検証する。
- ゲストアクセス: 未ログインの状態で`GET /`・`GET /books`にアクセスしても200で表示されることを
  検証する。
- 詳細画面への遷移: 一覧の書籍タイトルのリンク先が`GET /books/{book}`になっていること、
  実際にアクセスして200が返る（ルーティングが成立している）ことを検証する。
- 書籍登録画面への遷移（認可分岐）:
  - ログイン済みユーザーが`GET /books/create`にアクセスすると200で表示されることを検証する。
  - 未ログインユーザーが`GET /books/create`にアクセスすると`/login`にリダイレクトされることを
    検証する。
- モデルのリレーション: `Book`の`genres()`（多対多）、`Genre`の`books()`（多対多）、
  `User`の`books()`（1対多、`created_by`）が正しく取得できることを検証する。
