> この設計書は、この機能を実装した時点の記録です。このあとは更新していません。

# お気に入り一覧画面 設計書

[GitHub Issue #8](https://github.com/mai-omi/bookshelf-app/issues/8) の内容をもとにまとめた設計書。
実装コードはまだ書かない。設計レビュー用のドキュメント。

## 概要

ログイン中のユーザーが、自分がお気に入り登録した書籍の一覧を見る画面。お気に入りのトグル機能
自体（`POST /books/{book}/favorites`）と`favorites`テーブルは
[#4](https://github.com/mai-omi/bookshelf-app/issues/4)の時点ですでに実装済みで、本Issueでは
その一覧表示画面（`GET /favorites`）のみを新設する。

- `GET /favorites`: ログイン中のユーザーがお気に入り登録した書籍を、10件/ページで
  ページネーション表示する
- `GET /books/{book}`: 一覧の書籍タイトルを押すと書籍詳細画面に遷移する（既存のルート、
  [#3](https://github.com/mai-omi/bookshelf-app/issues/3)・[#4](https://github.com/mai-omi/bookshelf-app/issues/4)で実装済み）

## 受け入れ条件

- ログイン中のユーザーが`GET /favorites`にアクセスすると、自分がお気に入り登録した書籍が
  10件/ページでページネーション表示される。
- 未ログインで`GET /favorites`にアクセスすると`/login`にリダイレクトされる。
- お気に入りが1件も登録されていない場合は、「お気に入りに登録された書籍はありません。」の
  ようなメッセージと、書籍一覧へのリンクを表示する（一覧がエラーにならないこと）。
- 一覧の各書籍カードに、タイトル・著者・ISBNが表示される。
- 書籍タイトルを押すと`GET /books/{book}`（書籍詳細画面）に遷移する。
- 一覧上の「お気に入りから解除」ボタンでお気に入りを解除できる（既存の
  `POST /books/{book}/favorites`をそのまま利用、[#4](https://github.com/mai-omi/bookshelf-app/issues/4)で実装済み）。
- 一覧に表示されるのは、ログイン中のユーザー自身のお気に入りのみで、他人のお気に入りは
  表示されない。

## 変えないもの

- **提供済みBladeテンプレート**: `resources/views/favorites/index.blade.php`はそのまま使用する。
- **URL／HTTPメソッド**: `GET /favorites`は固定とし、変更しない。
- **お気に入りのトグル処理**: `FavoriteController@toggle`・`POST /books/{book}/favorites`の
  実装（#4）はそのまま変更しない。
- **1ページあたりの件数**: 要件シートの「10件/ページ」を変更しない（Laravel標準の
  `paginate(10)`を使用）。
- **Laravel規約**: 既存の`favorites`テーブル（複合主キー、id列なし）、`User::favoriteBooks()`
  リレーション（#4で実装済み）をそのまま使用する。
- **本Issueで作らないもの**: ランキング画面（[#13](https://github.com/mai-omi/bookshelf-app/issues/13)）は対象外。

## 増えるテーブル

本Issueによる新規テーブルの追加はない。既存の`favorites`テーブル
（[#4](https://github.com/mai-omi/bookshelf-app/issues/4)で作成済み、変更なし）をそのまま使用する。

```mermaid
erDiagram
    users ||--o{ favorites : "user_id"
    books ||--o{ favorites : "book_id"

    users {
        bigint id PK
        varchar name
    }
    books {
        bigint id PK
        varchar title
        varchar author
        varchar isbn UK
    }
    favorites {
        bigint user_id PK, FK
        bigint book_id PK, FK
    }
```

## 増える画面

| # | 画面名 | URL / メソッド | 認証 | 本Issueでの実装範囲 |
|---|--------|------------------|------|------|
| 1 | お気に入り一覧画面 | `GET /favorites` | 要認証 | 新規実装 |

## 入力チェックとメッセージ一覧

本画面自体にはユーザーが入力するフォームがないため、バリデーションルールはない。一覧上の
お気に入り解除ボタンは、#4で実装済みの`FavoriteController@toggle`をそのまま利用するため、
新たなメッセージも追加しない。

## テスト観点

- お気に入り一覧の正常系: ログイン中のユーザーが複数の書籍をお気に入り登録した状態で
  `GET /favorites`にアクセスし、それらの書籍のタイトル・著者・ISBNが表示されることを検証する。
- 自分のお気に入りのみ表示: 他のユーザーがお気に入り登録した書籍が、自分の一覧には
  表示されないことを検証する。
- ページネーション: 11件以上お気に入り登録した状態でアクセスし、1ページ目に10件、
  2ページ目に残りが表示されることを検証する。
- 空の一覧: お気に入りが0件の状態でアクセスし、一覧がエラーにならず
  「お気に入りに登録された書籍はありません。」等の文言と書籍一覧へのリンクが
  表示されることを検証する。
- 未ログインアクセス: 未ログインの状態で`GET /favorites`にアクセスすると`/login`に
  リダイレクトされることを検証する。
- 書籍詳細への遷移: 一覧の書籍タイトルのリンク先が`GET /books/{book}`になっていること、
  実際にアクセスして200が返ることを検証する。
- お気に入り解除: 一覧から「お気に入りから解除」ボタンを押すと、お気に入りが解除され、
  再度一覧にアクセスするとその書籍が一覧から消えていることを検証する。
