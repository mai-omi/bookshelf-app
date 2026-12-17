> この設計書は、この機能を実装した時点の記録です。このあとは更新していません。

# 書籍登録画面 設計書

[GitHub Issue #5](https://github.com/mai-omi/bookshelf-app/issues/5) の内容をもとにまとめた設計書。
実装コードはまだ書かない。設計レビュー用のドキュメント。

## 概要

ログイン済みユーザーが新しい書籍を登録する画面。画面自体（`GET /books/create`）と、送信先の
ルート名（`books.store`）は[#3](https://github.com/mai-omi/bookshelf-app/issues/3)の時点で
すでに用意されており、保存処理（`POST /books`）は`abort(501)`のまま未実装だった。本Issueで
この保存処理（バリデーション・登録・ジャンル紐付け）を実装する。

- `GET /books/create`: 入力フォームを表示する（#3で実装済み、認可・画面自体は変更しない）
- `POST /books`: バリデーション通過後、書籍を登録し、選択されたジャンルと紐付ける

## 受け入れ条件

- ログイン済みで`GET /books/create`にアクセスすると、タイトル・著者・ISBN・出版日・説明・
  画像URLの入力欄と、全ジャンルのチェックボックス（複数選択可）が表示される（#3で実装済み）。
- 未ログインで`GET /books/create`にアクセスすると`/login`にリダイレクトされる（#3で実装済み）。
- 全項目を有効な内容で入力して「登録」ボタンを押すと（`POST /books`）、書籍が登録され、
  選択したジャンルとの紐付け（`book_genre`）が作成される。
- 登録成功後、登録した書籍の詳細画面（`GET /books/{book}`）にリダイレクトされ、
  フラッシュメッセージ「書籍を登録しました。」が表示される。
- バリデーションエラー時は、入力内容を保持したまま同じフォームに戻り、エラーメッセージが
  表示される。
- 登録した書籍の作成者（`created_by`）には、ログイン中のユーザーが自動的に設定される
  （フォームでの入力・選択はできない）。

## 変えないもの

- **提供済みBladeテンプレート**: `resources/views/books/create.blade.php`・
  `resources/views/books/_form.blade.php`はそのまま使用する。
- **URL／HTTPメソッド**: `GET /books/create`・`POST /books`は固定とし、変更しない。
- **`GET /books/create`の実装**: #3で実装済みの表示・認可（`auth`ミドルウェアによる
  `/login`リダイレクト）はそのまま変更しない。
- **Laravel規約**: FormRequestによるバリデーション、`$table->timestamps()`等の既存の方針を踏襲する。
- **本Issueで作らないもの**: 書籍編集画面（`PUT /books/{book}`、[#6](https://github.com/mai-omi/bookshelf-app/issues/6)の範囲）の保存処理は引き続き`abort(501)`のままとし、本Issueでは実装しない。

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

本Issueによる新規画面の追加はない。`GET /books/create`（#3で実装済み）の保存処理
（`POST /books`）を本Issueで実装する。

| # | 画面名 | URL / メソッド | 認証 | 本Issueでの実装範囲 |
|---|--------|------------------|------|------|
| 1 | 書籍登録画面 | `GET /books/create`（#3実装済み）, `POST /books` | 要認証 | 保存処理（バリデーション・登録・ジャンル紐付け）を実装 |

## 入力チェックとメッセージ一覧

| 項目 | ルール | エラーメッセージ |
|---|---|---|
| title | `required\|string\|max:255` | タイトルは必須です。 |
| author | `required\|string\|max:255` | 著者は必須です。 |
| isbn | `required\|string\|size:13\|unique:books,isbn` | ISBNは13桁で入力してください。／このISBNは既に登録されています。 |
| published_date | `required\|date` | 出版日は必須です。 |
| description | `nullable\|string` | — |
| image_url | `nullable\|url\|max:255` | — |
| genres | `required\|array\|min:1` | ジャンルを1つ以上選択してください。 |
| genres.* | `exists:genres,id` | 選択されたジャンルが存在しません。 |

- FormRequest（`StoreBookRequest`）の`messages()`にこれらの文言を定義する。
- 他画面と同様、必須エラーは「〜は必須です。」の形式（会員登録・ログインのみ別形式、本画面は対象外）。

## テスト観点

- 書籍登録の正常系: 全項目を有効な内容で入力して登録すると、書籍が作成され、選択した
  ジャンルが`book_genre`に正しく紐付けられ、登録した書籍の詳細画面にリダイレクトされ、
  フラッシュメッセージ「書籍を登録しました。」が表示されることを検証する
  （`assertDatabaseHas('books', ...)`等）。
- 作成者の自動設定: 登録された書籍の`created_by`が、ログイン中のユーザーのIDになっていることを
  検証する。
- バリデーションエラー: title/author/isbn/published_date/genresの各未入力、isbnが13桁でない、
  isbn重複、画像URLが不正な形式、存在しないジャンルIDを指定した場合に、それぞれ対応する
  エラーメッセージが表示され、入力内容（選択済みジャンルを含む）が保持されることを検証する。
- 未ログインユーザーが`POST /books`に直接アクセスすると`/login`にリダイレクトされ、
  書籍が作成されないことを検証する（既存の`auth`ミドルウェアによる）。
- 複数ジャンルの同時選択: 2つ以上のジャンルを選択して登録した場合、両方が`book_genre`に
  登録されることを検証する。
