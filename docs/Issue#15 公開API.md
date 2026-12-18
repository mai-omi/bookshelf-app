> この設計書は、この機能を実装した時点の記録です。このあとは更新していません。

# 公開API 設計書

[GitHub Issue #15](https://github.com/mai-omi/bookshelf-app/issues/15) の内容をもとにまとめた設計書。
実装コードはまだ書かない。設計レビュー用のドキュメント。

## 概要

外部クライアント（他アプリ・将来のモバイルアプリ等）が書籍データをJSON形式で読み書きするための公開API。
対象は書籍の一覧取得・詳細取得・新規登録・更新・削除の5エンドポイントで、いずれも`/api/v1/books`配下に実装する。

- `GET /api/v1/books`: 書籍一覧をページネーション付きJSONで返す。キーワード検索・ジャンル絞り込みに対応し、
  各書籍にジャンル情報・平均評価（`average_rating`）・レビュー件数（`review_count`）を含める。
- `GET /api/v1/books/{book}`: 書籍詳細（ジャンル・レビュー一覧を含む）をJSONで返す。存在しないIDの場合は
  404エラーレスポンスを返す。
- `POST /api/v1/books`: 書籍を新規登録する。バリデーション通過時は書籍と`book_genre`の紐付けを作成し201を返す。
  失敗時は422のバリデーションエラーレスポンスを返す。
- `PUT /api/v1/books/{book}`: 書籍を更新する。バリデーション通過時は書籍情報とジャンルの紐付け（sync）を
  更新する。存在しないIDの場合は404エラーレスポンスを返す。
- `DELETE /api/v1/books/{book}`: 書籍を削除する。紐づく`reviews`・`favorites`・`book_genre`は既存の
  FK `cascadeOnDelete()`により自動的に削除される。存在しないIDの場合は404エラーレスポンスを返す。

基本機能フェーズでは認証・認可を行わない（★応用機能のSanctum認証は対象外）。そのため、登録者を表す
`created_by`はリクエストボディの`user_id`パラメータから設定する。

## 受け入れ条件

- `GET /api/v1/books`が200で、各書籍に`title`/`author`/`isbn`等の基本情報に加えて`genres`（配列）・
  `average_rating`・`review_count`を含むJSONを返す。
- `GET /api/v1/books`は`keyword`（タイトル・著者の部分一致）・`genre_id`（絞り込み）・`page`・`per_page`
  （デフォルト10、最大100）のクエリパラメータに対応する。
- `GET /api/v1/books/{book}`が200で、書籍詳細（`genres`・紐づく`reviews`の一覧を含む）をJSONで返す。
- 存在しない書籍IDで`GET /api/v1/books/{book}`・`PUT /api/v1/books/{book}`・`DELETE /api/v1/books/{book}`
  にアクセスすると、404＋`{"error": "書籍が見つかりませんでした。"}`を返す。
- `POST /api/v1/books`にバリデーション通過するJSONを送ると、`books`テーブルにレコードが作成され、
  指定した`genres`の数だけ`book_genre`にレコードが作成され、201＋作成された書籍のJSONを返す。
- `POST /api/v1/books`・`PUT /api/v1/books/{book}`にバリデーション不正なJSONを送ると、Laravel標準の
  422＋`{"message": "...", "errors": {...}}`形式のレスポンスを返す。
- `PUT /api/v1/books/{book}`で既存書籍を更新すると、書籍情報が更新され、`genres`が指定内容に同期
  （`sync()`）される（不要になったジャンルの紐付けは削除され、新しいジャンルの紐付けが追加される）。
- `DELETE /api/v1/books/{book}`で書籍を削除すると、204（レスポンスボディなし）を返し、`books`テーブルから
  レコードが消え、紐づいていた`reviews`・`favorites`・`book_genre`のレコードも消える。
- 本APIへのアクセスに認証は不要（未ログイン・トークンなしでも全エンドポイントが利用できる）。

## 変えないもの

- **既存テーブル（`books`/`genres`/`book_genre`/`reviews`/`favorites`）**: 構成・カラム・制約は変更しない。
  本Issueによる新規テーブルの追加・既存テーブルのカラム追加はない。
- **削除時の関連データ処理**: `book_genre.book_id`・`reviews.book_id`・`favorites.book_id`に既に設定済みの
  FK `cascadeOnDelete()`にまかせ、アプリ層で個別の削除処理（`$book->reviews()->delete()`等）は追加しない。
- **認証基盤**: Sanctumトークン認証の導入は★応用機能であり、本Issue（基本段階）では着手しない。
  公開APIは認証なしでアクセスできる状態のままとする。
- **Web側の実装**: `routes/web.php`の`books.*`系ルート・Web用`BookController`・`BookPolicy`・
  `StoreBookRequest`/`UpdateBookRequest`（Web版）はそのまま使用し、本Issueでは変更しない。
  公開API用の実装はすべて`App\Http\Controllers\Api`名前空間・`App\Http\Requests\Api`名前空間に分離し、
  Web側の画面機能に影響を与えない。
- **ISBNのUNIQUE制約**: `books.isbn`のUNIQUE制約はWeb・APIで共用する1つの制約のままとし、
  API専用のISBN管理の仕組みは追加しない（`required|string|size:13|unique:books,isbn`というルール自体は
  Web版と同じ基準を踏襲する）。
- **ルート名の分離**: 公開APIのルート名は`api.v1.books.*`とし、Web側の`books.*`（`books.index`等）と
  名前が衝突しないようにする。

## 増えるテーブル

本Issueによる新規テーブルの追加・既存テーブルの変更はない。既存の`books`・`genres`・`book_genre`・
`reviews`・`favorites`テーブルをそのまま読み書きする。

```mermaid
erDiagram
    users ||--o{ books : "created_by"
    users ||--o{ reviews : "user_id"
    users ||--o{ favorites : "user_id"
    books ||--o{ reviews : "book_id"
    books ||--o{ book_genre : "book_id"
    genres ||--o{ book_genre : "genre_id"
    books ||--o{ favorites : "book_id"

    users {
        bigint id PK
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
    reviews {
        bigint id PK
        bigint book_id FK
        bigint user_id FK
        tinyint rating
        text comment
    }
    favorites {
        bigint user_id PK, FK
        bigint book_id PK, FK
    }
```

## 増える画面

画面はないが、増えるエンドポイントを一覧にする。

| # | エンドポイント | URL / メソッド | 認証 | 概要 |
|---|----------------|------------------|------|------|
| 1 | 書籍一覧取得 | `GET /api/v1/books` | 不要 | ジャンル・平均評価・レビュー件数付きの書籍一覧（ページネーション） |
| 2 | 書籍詳細取得 | `GET /api/v1/books/{book}` | 不要 | ジャンル・レビュー一覧付きの書籍詳細 |
| 3 | 書籍新規登録 | `POST /api/v1/books` | 不要 | 書籍と`book_genre`の新規作成 |
| 4 | 書籍更新 | `PUT /api/v1/books/{book}` | 不要 | 書籍情報の更新とジャンルの再同期 |
| 5 | 書籍削除 | `DELETE /api/v1/books/{book}` | 不要 | 書籍の削除（関連データはFK cascadeで削除） |

ルート名は`api.v1.books.index`/`api.v1.books.show`/`api.v1.books.store`/`api.v1.books.update`/
`api.v1.books.destroy`とし、コントローラは`App\Http\Controllers\Api\BookController`に実装する。

## 入力チェックとメッセージ一覧

### 書籍一覧取得（`GET /api/v1/books`）

| 項目 | ルール | エラーメッセージ |
|---|---|---|
| keyword | `nullable\|string\|max:255` | — |
| genre_id | `nullable\|integer\|exists:genres,id` | — |
| page | `nullable\|integer\|min:1` | — |
| per_page | `nullable\|integer\|min:1\|max:100` | — |

検索・絞り込みパラメータは任意項目のため、個別の日本語エラーメッセージは定義せず、不正な型・範囲の場合は
Laravel標準の422レスポンスをそのまま返す。

### 書籍新規登録・更新（`POST /api/v1/books`, `PUT /api/v1/books/{book}`）

| 項目 | ルール | エラーメッセージ |
|---|---|---|
| user_id | `required\|integer\|exists:users,id` | ユーザーIDは必須です。／指定されたユーザーが存在しません。 |
| title | `required\|string\|max:255` | タイトルは必須です。 |
| author | `required\|string\|max:255` | 著者は必須です。 |
| isbn | `required\|string\|size:13\|unique:books,isbn`（更新時は`Rule::unique('books','isbn')->ignore($this->route('book'))`） | ISBNは必須です。／ISBNは13桁で入力してください。／このISBNは既に登録されています。 |
| published_date | `required\|date` | 出版日は必須です。／出版日は有効な日付で入力してください。 |
| description | `nullable\|string` | — |
| image_url | `nullable\|url\|max:255` | — |
| genres | `required\|array\|min:1` | ジャンルを1つ以上選択してください。 |
| genres.* | `integer\|exists:genres,id` | 選択されたジャンルが存在しません。 |

`user_id`はWeb版の`created_by`（`Auth::id()`）に相当する値で、公開APIには認証がないためリクエスト側から
明示的に受け取る。バリデーションルール・メッセージは`App\Http\Requests\Api\StoreBookRequest`・
`App\Http\Requests\Api\UpdateBookRequest`の`rules()`・`messages()`に定義し、Web版の
`StoreBookRequest`/`UpdateBookRequest`とは別クラスとする（`user_id`の有無が異なるため）。

### 共通のエラーレスポンス

| ケース | ステータス | レスポンス |
|---|---|---|
| バリデーションエラー（store/update） | 422 | Laravel標準形式 `{"message": "...", "errors": {...}}` |
| 存在しない書籍ID（show/update/destroy） | 404 | `{"error": "書籍が見つかりませんでした。"}` |
| 正常系（store） | 201 | 作成された書籍のJSON |
| 正常系（update/index/show） | 200 | 書籍（一覧／詳細）のJSON |
| 正常系（destroy） | 204 | レスポンスボディなし |

404の共通化は、`App\Exceptions\Handler::render()`で`ModelNotFoundException`を捕捉し、
リクエストパスが`api/*`の場合のみ上記JSONを返すことで実現する（`api/*`以外では従来通りのHTML 404を返す）。

## テスト観点

- **一覧取得の正常系**: `GET /api/v1/books`が200を返し、各要素に`genres`・`average_rating`・
  `review_count`が含まれることを検証する。レビューがない書籍では`average_rating`が`null`、
  `review_count`が`0`になることを確認する。
- **一覧取得のページネーション**: 11件以上の書籍がある状態で`page`・`per_page`を指定し、
  想定件数・想定ページの書籍が返ることを検証する。`per_page`に101等の範囲外の値を指定すると
  422になることを確認する。
- **一覧取得の検索・絞り込み**: `keyword`でタイトル・著者が部分一致する書籍のみ返ること、
  `genre_id`で指定ジャンルに紐づく書籍のみ返ることを検証する。
- **詳細取得の正常系**: `GET /api/v1/books/{book}`が200を返し、`genres`と紐づく`reviews`が
  含まれることを検証する。
- **詳細取得の異常系**: 存在しない書籍IDで`GET /api/v1/books/{book}`にアクセスすると404＋
  `{"error": "書籍が見つかりませんでした。"}`が返ることを検証する。
- **新規登録の正常系**: バリデーション通過するJSONを`POST /api/v1/books`に送ると201が返り、
  `books`テーブルに1件、指定したジャンル数だけ`book_genre`テーブルにレコードが作成されることを
  `assertDatabaseHas`で検証する。
- **新規登録の異常系**: `user_id`/`title`/`author`/`isbn`/`published_date`/`genres`の各必須項目が
  未入力の場合、ISBNが13桁でない場合、ISBNが重複する場合、存在しない`user_id`・`genres.*`を
  指定した場合に、それぞれ422＋対応するエラーメッセージが返ることを検証する。
- **更新の正常系**: `PUT /api/v1/books/{book}`で書籍情報を更新すると200が返り、`books`テーブルの
  該当レコードが更新され、`genres`の紐付けが新しい内容に同期（sync）される
  （削除されたジャンルの`book_genre`行が消え、追加されたジャンルの行が増える）ことを検証する。
- **更新の異常系**: 存在しない書籍IDで`PUT /api/v1/books/{book}`にアクセスすると404が返ること、
  バリデーション不正時に422が返ることを検証する。
- **削除の正常系**: `DELETE /api/v1/books/{book}`が204を返し、`books`テーブルから該当レコードが
  消えること、紐づいていた`reviews`・`favorites`・`book_genre`のレコードも消えることを
  `assertDatabaseMissing`で検証する。
- **削除の異常系**: 存在しない書籍IDで`DELETE /api/v1/books/{book}`にアクセスすると404が返ることを
  検証する。
- **認証不要であることの確認**: 未ログイン（`Auth::check()`が`false`）の状態で全5エンドポイントに
  アクセスでき、`/login`へのリダイレクトや401/403が発生しないことを検証する。
- **Web側への影響がないことの回帰確認**: 本Issueの変更後も、既存の`books.*`（Web）系テストが
  すべて通過すること（ルート名・コントローラの分離による衝突がないこと）を確認する。
