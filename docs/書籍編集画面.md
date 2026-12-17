> この設計書は、この機能を実装した時点の記録です。このあとは更新していません。

# 書籍編集画面 設計書

[GitHub Issue #6](https://github.com/mai-omi/bookshelf-app/issues/6) の内容をもとにまとめた設計書。
実装コードはまだ書かない。設計レビュー用のドキュメント。

## 概要

書籍の作成者本人が、登録済みの書籍情報（タイトル・著者・ISBN・出版日・説明・画像URL・ジャンル）を
変更する画面。画面自体（`GET /books/{book}/edit`）と認可チェックは
[#4](https://github.com/mai-omi/bookshelf-app/issues/4)の時点ですでに実装済みで、保存処理
（`PUT /books/{book}`）は`abort(501)`のまま未実装だった。本Issueでこの保存処理
（バリデーション・更新・ジャンル紐付けの更新）を実装する。

- `GET /books/{book}/edit`: 既存データが初期値として入った編集フォームを表示する
  （#4で実装済み、作成者本人以外は403）
- `PUT /books/{book}`: バリデーション通過後、書籍情報とジャンル紐付けを更新する

## 受け入れ条件

- 書籍の作成者本人が`GET /books/{book}/edit`にアクセスすると、既存データが初期値として
  表示された編集フォームが表示される（#4で実装済み）。作成者以外がアクセスすると403になる
  （#4で実装済み）。
- 作成者本人が内容を変更して「更新」ボタンを押すと（`PUT /books/{book}`）、バリデーション
  通過後、書籍情報と選択し直したジャンルとの紐付けが更新される。
- 更新成功後、書籍の詳細画面（`GET /books/{book}`）にリダイレクトされ、フラッシュメッセージ
  「書籍情報を更新しました。」が表示される。
- バリデーションエラー時は、入力内容を保持したまま同じフォームに戻り、エラーメッセージが
  表示される。
- 作成者以外が`PUT /books/{book}`に直接アクセス（送信）すると403になり、更新されない。
- ISBNのユニークチェックは、自分自身（編集対象の書籍）を除外して行う（他の書籍と重複しなければ、
  自分の元のISBNのまま更新してもエラーにならない）。
- 書籍の作成者（`created_by`）は更新できない（フォームに入力・選択欄がなく、更新処理でも
  変更しない）。

## 変えないもの

- **提供済みBladeテンプレート**: `resources/views/books/edit.blade.php`・
  `resources/views/books/_form.blade.php`はそのまま使用する。
- **URL／HTTPメソッド**: `GET /books/{book}/edit`・`PUT /books/{book}`は固定とし、変更しない。
- **`GET /books/{book}/edit`の実装**: #4で実装済みの表示・認可（`BookPolicy::update`による403）は
  そのまま変更しない。
- **入力項目とバリデーションルール**: [#5](https://github.com/mai-omi/bookshelf-app/issues/5)の
  書籍登録画面で定めたルール・エラーメッセージの方針を踏襲する（ISBNのユニーク制約の除外方法のみ、
  編集画面特有の扱いとする）。
- **本Issueで作らないもの**: 書籍削除（`DELETE /books/{book}`、[#4](https://github.com/mai-omi/bookshelf-app/issues/4)で実装済み）には触れない。

## 増えるテーブル

本Issueによる新規テーブルの追加はない。既存の`books`・`genres`・`book_genre`テーブル
（[#3](https://github.com/mai-omi/bookshelf-app/issues/3)で作成済み、変更なし）をそのまま使用する。

```mermaid
erDiagram
    users ||--o{ books : "created_by"
    books ||--o{ book_genre : "book_id"
    genres ||--o{ book_genre : "genre_id"

    users {
        bigint id PK
        varchar name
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

本Issueによる新規画面の追加はない。`GET /books/{book}/edit`（#4で実装済み）の保存処理
（`PUT /books/{book}`）を本Issueで実装する。

| # | 画面名 | URL / メソッド | 認証 | 本Issueでの実装範囲 |
|---|--------|------------------|------|------|
| 1 | 書籍編集画面 | `GET /books/{book}/edit`（#4実装済み）, `PUT /books/{book}` | 要認証＋作成者本人 | 保存処理（バリデーション・更新・ジャンル紐付けの更新）を実装 |

## 入力チェックとメッセージ一覧

| 項目 | ルール | エラーメッセージ |
|---|---|---|
| title | `required\|string\|max:255` | タイトルは必須です。 |
| author | `required\|string\|max:255` | 著者は必須です。 |
| isbn | `required\|string\|size:13\|unique:books,isbn,{book},id`（自分自身を除外） | ISBNは13桁で入力してください。／このISBNは既に登録されています。 |
| published_date | `required\|date` | 出版日は必須です。 |
| description | `nullable\|string` | — |
| image_url | `nullable\|url\|max:255` | — |
| genres | `required\|array\|min:1\|max:50` | ジャンルを1つ以上選択してください。 |
| genres.* | `exists:genres,id` | 選択されたジャンルが存在しません。 |

- 書籍登録画面（#5）の`StoreBookRequest`と同じ文言・方針を踏襲する。編集専用の
  `UpdateBookRequest`を新設し、ISBNのユニークチェックのみ編集対象の書籍を除外する点が異なる。

## テスト観点

- 書籍編集の正常系: 作成者本人が全項目を変更して更新すると、書籍情報が更新され、
  選択し直したジャンルが`book_genre`に正しく反映され、詳細画面にリダイレクトされ、
  フラッシュメッセージ「書籍情報を更新しました。」が表示されることを検証する
  （`assertDatabaseHas('books', ...)`等）。
- ISBN自己除外: 編集時にISBNを変更せずそのまま送信しても、ユニークエラーにならず
  正常に更新できることを検証する。他の書籍で使われているISBNに変更しようとすると
  エラーになることを検証する。
- バリデーションエラー: title/author/isbn/published_date/genresの各未入力、isbnが13桁でない、
  画像URLが不正な形式、存在しないジャンルIDを指定した場合に、それぞれ対応するエラー
  メッセージが表示され、入力内容が保持されることを検証する。
- 認可: 作成者以外のユーザーが`PUT /books/{book}`に直接アクセスすると403になり、
  書籍が更新されないことを検証する。未ログインユーザーは`/login`にリダイレクトされることを
  検証する。
- ジャンルの入れ替え: 既存のジャンル紐付けを解除し、別のジャンルを新たに選択して更新した場合、
  古い紐付けが削除され、新しい紐付けのみが残ることを検証する（`sync()`の動作確認）。
- `created_by`が更新されないこと: 更新リクエストに関係なく、書籍の作成者が変わらないことを
  検証する。
