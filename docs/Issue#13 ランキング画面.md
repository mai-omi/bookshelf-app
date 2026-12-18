> この設計書は、この機能を実装した時点の記録です。このあとは更新していません。

# ランキング画面 設計書

[GitHub Issue #13](https://github.com/mai-omi/bookshelf-app/issues/13) の内容をもとにまとめた設計書。
実装コードはまだ書かない。設計レビュー用のドキュメント。

## 概要

レビューの平均評価が高い書籍を、ゲストを含む全ユーザーが閲覧できるランキング画面。

- `GET /ranking`: レビューが1件以上ある書籍を対象に、レビューの平均評価（`rating`の平均値）が
  高い順にTOP10件を表示する。レビューが1件もない書籍はランキングに表示しない。未認証の
  ゲストもアクセス可能（認証ミドルウェアなし）。

ビュー（`resources/views/ranking/index.blade.php`）はデザインUI・画面設計に基づき提供済みで、
`$rankedBooks`という変数名（各要素は`reviews_avg_rating`・`reviews_count`を属性として持つ`Book`の
コレクション）を前提に実装されている。本Issueでは、この変数を用意するルーティング・
コントローラ（`RankingController`）を新規実装する。ナビゲーション
（`resources/views/layouts/navigation.blade.php`）には`ranking.index`という名前付きルートへの
リンクが`@if(Route::has('ranking.index'))`で囲われた形で先行して埋め込み済みのため、
ルート名を`ranking.index`とすることでリンクが有効になる。

## 受け入れ条件

- ゲスト（未ログイン）・ログイン済みのどちらの状態で`GET /ranking`にアクセスしても、
  ランキング画面が表示される（`/login`へのリダイレクトは発生しない）。
- レビューが1件以上投稿されている書籍のみを対象に、レビューの平均評価（`rating`の平均）が
  高い順に並んだ書籍が表示される。
- 対象書籍が11件以上ある場合は、上位10件のみが表示される（11位以下は表示されない）。
- レビューが1件も投稿されていない書籍は、ランキングに表示されない。
- レビューが投稿された書籍が1件もない場合は、「まだレビューが投稿された書籍がありません。」
  というメッセージが表示される（`resources/views/ranking/index.blade.php`の
  `$rankedBooks->isEmpty()`分岐で提供済み）。
- 各書籍には、平均評価（星表示・数値）とレビュー件数が表示される
  （ビュー側で`reviews_avg_rating`・`reviews_count`を参照する形で提供済み）。
- 各書籍の行をクリックすると、該当書籍の詳細画面（`books.show`）に遷移する。
- 平均評価が同点の書籍が複数ある場合の順位の決め方は、要件シートに明記がないため、
  本実装では同点書籍間を`books.id`昇順（登録が古い順）で安定的に並べる。

## 変えないもの

- **提供済みBladeテンプレート**: `resources/views/ranking/index.blade.php`はそのまま使用する。
  `$rankedBooks`という変数名、および各要素が`reviews_avg_rating`・`reviews_count`属性を
  持つことを前提とした実装（`withAvg`・`withCount`相当のEagerロード結果）を変更しない。
- **提供済みナビゲーション**: `resources/views/layouts/navigation.blade.php`の
  `Route::has('ranking.index')`によるリンク表示はそのまま使用する。ルート名を
  `ranking.index`とする前提を変えない。
- **既存テーブル**: `books`テーブル・`reviews`テーブル（[#3](https://github.com/mai-omi/bookshelf-app/issues/3)・
  [#7](https://github.com/mai-omi/bookshelf-app/issues/7)で作成済み）をそのまま使用する。本Issueに
  よるテーブル・カラムの追加変更はない。
- **認可**: ランキング画面の閲覧に認可の概念はなく、誰でも（ゲストでも）閲覧できる
  （要件シート「ゲストもアクセス可能」の記載どおり）。ミドルウェア・Policyは使用しない。
- **本Issueで作らないもの**: ジャンル別ランキング、期間別ランキング、ページネーションなど
  要件シートに記載のない追加機能は実装しない（TOP10固定表示のみ）。

## 増えるテーブル

本Issueによる新規テーブルの追加・既存テーブルの変更はない。既存の`books`テーブル
（[#3](https://github.com/mai-omi/bookshelf-app/issues/3)で作成済み）・`reviews`テーブル
（[#7](https://github.com/mai-omi/bookshelf-app/issues/7)で作成済み）を読み取り専用で集計に使用する。

```mermaid
erDiagram
    books ||--o{ reviews : "book_id"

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
    reviews {
        bigint id PK
        bigint book_id FK
        bigint user_id FK
        tinyint rating
        text comment
    }
```

## 増える画面

| # | 画面名 | URL / メソッド | 認証 | 本Issueでの実装範囲 |
|---|--------|------------------|------|------|
| 1 | ランキング画面 | `GET /ranking`（`ranking.index`） | 不要（ゲスト可） | 新規実装。`RankingController@index`で、レビューが1件以上ある書籍を平均評価降順にTOP10件取得し、`resources/views/ranking/index.blade.php`（提供済み）に渡す |

## 入力チェックとメッセージ一覧

本画面はクエリパラメータ・フォーム入力を受け付けない表示専用画面のため、バリデーション対象の
入力項目はない。

| 項目 | ルール | メッセージ |
|---|---|---|
| `GET /ranking`へのアクセス | 認証不要（ミドルウェアなし） | ゲスト・ログイン済みのどちらもそのまま画面を表示する（リダイレクト・エラーなし）。 |
| 表示対象書籍の絞り込み | レビュー件数（`reviews_count`）が1件以上であること | 対象外の書籍（レビュー0件）はエラーにはせず、単に一覧から除外する。 |
| 表示件数 | 平均評価降順で上位10件まで | 11位以下はエラーにはせず、単に表示しない。 |

## テスト観点

- 未ログインアクセス（正常系）: ゲストが`GET /ranking`にアクセスすると、200で画面が表示され
  `/login`へのリダイレクトが発生しないことを検証する。
- ログイン済みアクセス（正常系）: ログイン中のユーザーが`GET /ranking`にアクセスしても、
  同様に200で画面が表示されることを検証する。
- 平均評価降順の並び替え: 平均評価が異なる複数の書籍にレビューを投稿し、
  平均評価の高い順に表示されることを検証する。
- レビュー0件の書籍の除外: レビューが1件も投稿されていない書籍が、ランキングに
  表示されないことを検証する。
- TOP10件の上限: レビューが投稿された書籍が11件以上ある場合、上位10件のみが表示され、
  11位以下の書籍が表示されないことを検証する。
- 空の状態: レビューが投稿された書籍が1件もない場合、
  「まだレビューが投稿された書籍がありません。」が表示されることを検証する。
- 平均評価・レビュー件数の表示: 画面に表示される平均評価・レビュー件数が、実際に投稿された
  レビューの内容（`rating`の平均・件数）と一致することを検証する。
- 詳細画面への遷移: ランキング画面の書籍リンクをクリックすると、該当書籍の詳細画面
  （`books.show`）に遷移することを検証する。
