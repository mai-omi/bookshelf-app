> この設計書は、この機能を実装した時点の記録です。このあとは更新していません。

# レビュー編集画面 設計書

[GitHub Issue #7](https://github.com/mai-omi/bookshelf-app/issues/7) の内容をもとにまとめた設計書。
実装コードはまだ書かない。設計レビュー用のドキュメント。

## 概要

レビューの投稿者本人が、自分の投稿済みレビュー（評価・コメント）を変更する画面。画面自体
（`GET /reviews/{review}/edit`）と認可チェックは[#4](https://github.com/mai-omi/bookshelf-app/issues/4)
の時点ですでに実装済みで、保存処理（`PUT /reviews/{review}`）は`abort(501)`のまま未実装だった。
本Issueでこの保存処理（バリデーション・更新）を実装する。[#6](https://github.com/mai-omi/bookshelf-app/issues/6)
（書籍編集画面）と同じ「先に用意された画面に、保存処理を実装する」進め方だが、レビューには
ISBNのような一意制約がないため、より単純な内容になる。

- `GET /reviews/{review}/edit`: 既存のrating/commentが初期値として入った編集フォームを表示する
  （#4で実装済み、投稿者本人以外は403）
- `PUT /reviews/{review}`: バリデーション通過後、レビューの評価・コメントを更新する

## 受け入れ条件

- レビューの投稿者本人が`GET /reviews/{review}/edit`にアクセスすると、既存の評価・コメントが
  初期値として表示された編集フォームが表示される（#4で実装済み）。投稿者以外がアクセスすると
  403になる（#4で実装済み）。
- 投稿者本人が評価・コメントを変更して「更新する」ボタンを押すと（`PUT /reviews/{review}`）、
  バリデーション通過後、レビューが更新される。
- 更新成功後、そのレビューが投稿されている書籍の詳細画面（`GET /books/{book}`）にリダイレクト
  され、フラッシュメッセージ「レビューを更新しました。」が表示される。
- バリデーションエラー時は、入力内容を保持したまま同じフォームに戻り、エラーメッセージが
  表示される。
- 投稿者以外が`PUT /reviews/{review}`に直接アクセス（送信）すると403になり、更新されない。
- レビューの投稿者（`user_id`）・対象の書籍（`book_id`）は更新できない（フォームに入力・選択欄が
  なく、更新処理でも変更しない）。

## 変えないもの

- **提供済みBladeテンプレート**: `resources/views/reviews/edit.blade.php`はそのまま使用する。
- **URL／HTTPメソッド**: `GET /reviews/{review}/edit`・`PUT /reviews/{review}`は固定とし、
  変更しない。
- **`GET /reviews/{review}/edit`の実装**: #4で実装済みの表示・認可（`ReviewPolicy::update`による
  403）はそのまま変更しない。
- **入力項目とバリデーションルール**: [#4](https://github.com/mai-omi/bookshelf-app/issues/4)の
  レビュー投稿（`StoreReviewRequest`）で定めたルール・エラーメッセージをそのまま踏襲する。
- **本Issueで作らないもの**: レビュー削除（`DELETE /reviews/{review}`、#4で実装済み）には触れない。

## 増えるテーブル

本Issueによる新規テーブルの追加はない。既存の`reviews`テーブル
（[#4](https://github.com/mai-omi/bookshelf-app/issues/4)で作成済み、変更なし）をそのまま使用する。

```mermaid
erDiagram
    books ||--o{ reviews : "book_id"
    users ||--o{ reviews : "user_id"

    books {
        bigint id PK
        varchar title
    }
    users {
        bigint id PK
        varchar name
    }
    reviews {
        bigint id PK
        bigint book_id FK
        bigint user_id FK
        tinyint rating
        text comment
    }
```

## 増える画面

本Issueによる新規画面の追加はない。`GET /reviews/{review}/edit`（#4で実装済み）の保存処理
（`PUT /reviews/{review}`）を本Issueで実装する。

| # | 画面名 | URL / メソッド | 認証 | 本Issueでの実装範囲 |
|---|--------|------------------|------|------|
| 1 | レビュー編集画面 | `GET /reviews/{review}/edit`（#4実装済み）, `PUT /reviews/{review}` | 要認証＋投稿者本人 | 保存処理（バリデーション・更新）を実装 |

## 入力チェックとメッセージ一覧

| 項目 | ルール | エラーメッセージ |
|---|---|---|
| rating | `required\|integer\|min:1\|max:5` | 評価は1〜5の範囲で選択してください。 |
| comment | `required\|string\|max:1000` | コメントは必須です。 |

- #4の`StoreReviewRequest`と同じ文言・方針を踏襲する。編集専用の`UpdateReviewRequest`を新設する。

## テスト観点

- レビュー編集の正常系: 投稿者本人が評価・コメントを変更して更新すると、レビューが更新され、
  そのレビューが投稿されている書籍の詳細画面にリダイレクトされ、フラッシュメッセージ
  「レビューを更新しました。」が表示されることを検証する（`assertDatabaseHas('reviews', ...)`等）。
- バリデーションエラー: rating未選択・範囲外（0や6）、comment未入力・1001文字以上の各ケースで
  エラーメッセージが表示され、入力内容が保持されることを検証する。
- 認可: 投稿者以外のユーザーが`PUT /reviews/{review}`に直接アクセスすると403になり、
  レビューが更新されないことを検証する。未ログインユーザーは`/login`にリダイレクトされることを
  検証する。
- `book_id`・`user_id`が更新されないこと: 更新リクエストに関係なく、レビューの投稿先の書籍・
  投稿者が変わらないことを検証する。
