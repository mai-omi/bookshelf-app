> この設計書は、この機能を実装した時点の記録です。このあとは更新していません。

# 書籍詳細画面 設計書

[GitHub Issue #4](https://github.com/mai-omi/bookshelf-app/issues/4) の内容をもとにまとめた設計書。
実装コードはまだ書かない。設計レビュー用のドキュメント。

## 概要

書籍の詳細情報に加えて、レビューの投稿・一覧表示、レビューへの「いいね」、書籍の「お気に入り」登録、
書籍・レビューの削除までを担う画面。Issue #3で作成した書籍一覧画面からの遷移先であり、ゲストでも
閲覧できるが、投稿・削除などの操作にはログインが必要。

- `GET /books/{book}`: 書籍詳細・ジャンル・レビュー一覧・いいね数・お気に入り状態を表示する
- `POST /books/{book}/favorites`: お気に入りのトグル（追加/解除）
- `POST /books/{book}/reviews`: レビューの投稿
- `POST /reviews/{review}/like`: レビューへの「いいね」のトグル（追加/解除）
- `DELETE /books/{book}`: 書籍の削除（作成者本人のみ）
- `DELETE /reviews/{review}`: レビューの削除（投稿者本人のみ）
- `GET /books/{book}/edit`・`GET /reviews/{review}/edit`: 編集ボタンからの画面遷移（認可チェックのみ）。
  編集フォームの表示・保存処理本体は、それぞれ[#6](https://github.com/mai-omi/bookshelf-app/issues/6)・
  [#7](https://github.com/mai-omi/bookshelf-app/issues/7)の範囲（Issue #3で`books.create`/`books.store`を
  先に扱ったのと同じ考え方）

Issue #3では、`book_genre`テーブルへの依存を避けるため暫定の最小ビュー（`books/detail.blade.php`）を
使っていたが、本Issueで提供済みの`books/show.blade.php`（レビュー・お気に入り・いいねを含む完全版）に
差し替える。

## 受け入れ条件

- `GET /books/{book}` で、タイトル・著者・ISBN・出版日・説明・画像・ジャンル・レビュー一覧・
  各レビューのいいね数が表示される。ゲストでもアクセスできる。
- ログイン済みユーザーが「お気に入り」ボタンを押すと、お気に入りの追加・解除がトグルされ、
  同じ詳細画面に戻る。未ログインの場合は`/login`にリダイレクトされる。
- ログイン済みユーザーが評価（1〜5）とコメントを入力して「投稿する」を押すと、バリデーション
  通過後にレビューが保存され、一覧に反映される。未ログインの場合は`/login`にリダイレクトされる。
  バリデーションエラー時は入力内容を保持したまま同じ画面に戻る。
- ログイン済みユーザーがレビューの「いいね」ボタンを押すと、いいねの追加・解除がトグルされる。
  未ログインの場合は`/login`にリダイレクトされる。
- 書籍の作成者本人が「編集」ボタンを押すと`GET /books/{book}/edit`に遷移する。作成者以外には
  編集・削除ボタンは表示されず、URLを直接叩いても403になる。
- 書籍の作成者本人が「削除」ボタンを押すと、書籍が削除され、書籍一覧画面にリダイレクトされる
  （フラッシュメッセージ「書籍を削除しました。」）。紐づくレビュー・お気に入り・ジャンル紐付けも
  削除される。
- レビューの投稿者本人が「編集」ボタンを押すと`GET /reviews/{review}/edit`に遷移する。投稿者以外には
  編集・削除ボタンは表示されず、URLを直接叩いても403になる。
- レビューの投稿者本人が「削除」ボタンを押すと、レビューが削除され、同じ書籍の詳細画面に
  リダイレクトされる（フラッシュメッセージ「レビューを削除しました。」）。紐づくいいねも削除される。

## 変えないもの

- **提供済みBladeテンプレート**: `resources/views/books/show.blade.php`（詳細・レビュー・お気に入り・
  いいねのUI一式）、`resources/views/books/edit.blade.php`・`resources/views/reviews/edit.blade.php`
  （編集フォーム自体は#6・#7で使用）はそのまま使用する。
- **URL／HTTPメソッド**: Issueに明記されたルートは固定とし、変更しない。
- **Laravel規約**: テーブル名はsnake_caseの複数形、主キーは`id`（中間テーブルを除く）、
  外部キー制約＋`cascadeOnDelete()`、`$table->timestamps()`を踏襲する（`favorites`・
  `review_likes`は`book_genre`と同様に複合主キー・id列なし）。
- **認可方針**: `BookPolicy`・`ReviewPolicy`を使用し、update/deleteは作成者・投稿者本人のみ許可、
  それ以外は403（基本機能設計書の方針を踏襲）。
- **本Issueで作らないもの**:
  - 書籍編集フォームの表示・保存処理（`GET/PUT /books/{book}/edit`の中身、#6の範囲）。本Issueでは
    `books.edit`（認可チェック＋提供済みビューの表示）のみ実装し、`books.update`はルート名のみ
    登録して`abort(501)`とする（Issue #3の`books.store`と同じ考え方）。
  - レビュー編集フォームの表示・保存処理（`GET/PUT /reviews/{review}/edit`の中身、#7の範囲）。
    同様に`reviews.edit`のみ実装し、`reviews.update`はルート名のみ登録して`abort(501)`とする。
  - お気に入り一覧画面（#8）、ランキング画面（#13）は対象外。

## 増えるテーブル

書籍詳細画面のレビュー・お気に入り・いいね機能のために、以下3テーブルを新設する
（根拠: シート11データ要件・シート12テーブル仕様書）。Issue #3で作成済みの`books`・`genres`・
`book_genre`は変更しない。

| No. | テーブル | 補足 |
|---|---|---|
| 1 | `reviews` | レビュー。`rating`は1〜5。`book_id`/`user_id`にUNIQUE制約なし（1人が同一書籍へ複数回投稿可）。 |
| 2 | `favorites` | お気に入りの中間テーブル。複合主キー（`user_id`,`book_id`）、id列なし。 |
| 3 | `review_likes` | いいねの中間テーブル。複合主キー（`user_id`,`review_id`）、id列なし。 |

外部キーはすべて`cascadeOnDelete()`。書籍・レビューが削除されると、紐づくレビュー・お気に入り・
いいねも自動的に削除される。

```mermaid
erDiagram
    users ||--o{ reviews : "user_id"
    users ||--o{ favorites : "user_id"
    users ||--o{ review_likes : "user_id"
    books ||--o{ reviews : "book_id"
    books ||--o{ favorites : "book_id"
    reviews ||--o{ review_likes : "review_id"

    users {
        bigint id PK
        varchar name
    }
    books {
        bigint id PK
        varchar title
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
    review_likes {
        bigint user_id PK, FK
        bigint review_id PK, FK
    }
```

## 増える画面

| # | 画面名 | URL / メソッド | 認証 | 本Issueでの実装範囲 |
|---|--------|------------------|------|------|
| 1 | 書籍詳細画面 | `GET /books/{book}` | ゲスト可 | 表示（レビュー・お気に入り・いいね状態含む）を実装 |
| 2 | お気に入りトグル | `POST /books/{book}/favorites` | 要認証 | 実装する |
| 3 | レビュー投稿 | `POST /books/{book}/reviews` | 要認証 | 実装する |
| 4 | レビューいいねトグル | `POST /reviews/{review}/like` | 要認証 | 実装する |
| 5 | 書籍削除 | `DELETE /books/{book}` | 要認証＋作成者本人 | 実装する |
| 6 | レビュー削除 | `DELETE /reviews/{review}` | 要認証＋投稿者本人 | 実装する |
| 7 | 書籍編集画面 | `GET /books/{book}/edit`, `PUT /books/{book}` | 要認証＋作成者本人 | 遷移（認可チェック）のみ。本体は#6 |
| 8 | レビュー編集画面 | `GET /reviews/{review}/edit`, `PUT /reviews/{review}` | 要認証＋投稿者本人 | 遷移（認可チェック）のみ。本体は#7 |

## 入力チェックとメッセージ一覧

| フォーム | 項目 | ルール | エラーメッセージ |
|---|---|---|---|
| レビュー投稿 | rating | `required\|integer\|min:1\|max:5` | 評価は1〜5の範囲で選択してください。 |
| | comment | `required\|string\|max:1000` | コメントは必須です。 |

- お気に入り・いいねのトグル操作自体にはバリデーションがない（ボタン押下のみ）。
- フラッシュメッセージ: レビュー投稿「レビューを投稿しました。」、書籍削除「書籍を削除しました。」、
  レビュー削除「レビューを削除しました。」。お気に入り・いいねはフラッシュなし（元画面に戻すのみ）。

## テスト観点

- **表示**: ゲスト・ログイン済みどちらでも書籍詳細（タイトル・著者・ISBN・出版日・説明・画像・
  ジャンル）が表示されること。レビューが0件のとき「まだレビューはありません。」が表示されること。
- **お気に入り**: ログイン済みユーザーが追加→一覧（DB）に反映→解除→DBから消える、の一連の
  トグル動作を検証する。未ログインでボタン相当の操作をすると`/login`にリダイレクトされることを
  検証する。
- **レビュー投稿**: 有効な評価・コメントで投稿が成功し、DBに保存され一覧に表示されることを検証する。
  rating未選択・範囲外（0や6）、comment未入力の各バリデーションエラーを検証する。未ログインでは
  `/login`にリダイレクトされることを検証する。
- **レビューいいね**: 追加→解除→再追加の3ステップと、DB上の確認を行う。未ログインでは`/login`に
  リダイレクトされることを検証する。
- **書籍削除**: 作成者本人が削除すると書籍が削除され一覧にリダイレクト、フラッシュメッセージが
  表示されることを検証する。削除に伴いレビュー・お気に入り・ジャンル紐付けも削除されることを
  `assertDatabaseMissing`等で検証する。作成者以外が削除しようとすると403になることを検証する。
- **レビュー削除**: 投稿者本人が削除するとレビューが削除され詳細画面にリダイレクトされることを
  検証する。削除に伴い紐づくいいねも削除されることを検証する。投稿者以外が削除しようとすると
  403になることを検証する。
- **編集ボタンの表示・認可**: 作成者/投稿者本人には編集・削除ボタンが表示され、それ以外には
  表示されないことを検証する。`GET /books/{book}/edit`・`GET /reviews/{review}/edit`に
  本人以外がアクセスすると403になることを検証する。
- **モデルのリレーション**: `Review`（`book`・`user`・`likedByUsers`）、`User`（`reviews`・
  `favoriteBooks`・`likedReviews`）、`Book`（`reviews`・`favoritedByUsers`）の各リレーションを
  検証する。
