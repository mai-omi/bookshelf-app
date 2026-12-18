<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all()->keyBy('email');

        // 5人のユーザーが11冊の書籍に対してレビューを投稿する（各書籍2〜4件、評価は3〜5）。
        $reviews = [
            ['isbn' => '9784101010014', 'email' => 'yamada@example.com', 'rating' => 5, 'comment' => '猫の視点が新鮮で、何度読んでも面白いです。'],
            ['isbn' => '9784101010014', 'email' => 'suzuki@example.com', 'rating' => 4, 'comment' => '文章は古風ですが、ユーモアがあって楽しめました。'],
            ['isbn' => '9784101010014', 'email' => 'tanaka@example.com', 'rating' => 3, 'comment' => 'テンポはゆっくりめですが味わい深い作品でした。'],
            ['isbn' => '9784101010014', 'email' => 'sato@example.com', 'rating' => 5, 'comment' => '皮肉の効いた語り口が癖になります。'],

            ['isbn' => '9784422100524', 'email' => 'yamada@example.com', 'rating' => 4, 'comment' => '人間関係の基本が整理されていて参考になりました。'],
            ['isbn' => '9784422100524', 'email' => 'tanaka@example.com', 'rating' => 5, 'comment' => '仕事でもプライベートでも役立つ内容でした。'],
            ['isbn' => '9784422100524', 'email' => 'sato@example.com', 'rating' => 3, 'comment' => '良い本ですが、内容がやや古典的に感じました。'],
            ['isbn' => '9784422100524', 'email' => 'takahashi@example.com', 'rating' => 4, 'comment' => '具体例が豊富でわかりやすかったです。'],

            ['isbn' => '9784873115658', 'email' => 'suzuki@example.com', 'rating' => 5, 'comment' => '実務にすぐ活かせる具体例が多く勉強になりました。'],
            ['isbn' => '9784873115658', 'email' => 'tanaka@example.com', 'rating' => 5, 'comment' => '新人教育の教材としても最適だと思います。'],
            ['isbn' => '9784873115658', 'email' => 'sato@example.com', 'rating' => 4, 'comment' => '命名やコメントの考え方が整理できました。'],
            ['isbn' => '9784873115658', 'email' => 'takahashi@example.com', 'rating' => 5, 'comment' => '何度も読み返したい技術書です。'],

            ['isbn' => '9784863940246', 'email' => 'yamada@example.com', 'rating' => 4, 'comment' => '自己管理の考え方が体系的にまとまっていました。'],
            ['isbn' => '9784863940246', 'email' => 'suzuki@example.com', 'rating' => 3, 'comment' => '内容は良いですが、分量が多く読み切るのが大変でした。'],
            ['isbn' => '9784863940246', 'email' => 'takahashi@example.com', 'rating' => 5, 'comment' => '人生観が変わるきっかけになりました。'],

            ['isbn' => '9784101010021', 'email' => 'tanaka@example.com', 'rating' => 3, 'comment' => '痛快な展開で読みやすかったです。'],
            ['isbn' => '9784101010021', 'email' => 'sato@example.com', 'rating' => 4, 'comment' => '主人公の性格がはっきりしていて感情移入しやすかったです。'],
            ['isbn' => '9784101010021', 'email' => 'takahashi@example.com', 'rating' => 4, 'comment' => 'テンポが良く一気に読めました。'],

            ['isbn' => '9784309226712', 'email' => 'yamada@example.com', 'rating' => 5, 'comment' => '人類史を俯瞰する視点が刺激的でした。'],
            ['isbn' => '9784309226712', 'email' => 'suzuki@example.com', 'rating' => 4, 'comment' => 'スケールの大きい内容で読み応えがありました。'],
            ['isbn' => '9784309226712', 'email' => 'sato@example.com', 'rating' => 3, 'comment' => '興味深い内容ですが、ボリュームがありました。'],

            ['isbn' => '9784048930598', 'email' => 'yamada@example.com', 'rating' => 5, 'comment' => '実践的なコーディング原則が学べました。'],
            ['isbn' => '9784048930598', 'email' => 'tanaka@example.com', 'rating' => 5, 'comment' => 'チーム開発での指針として役立っています。'],
            ['isbn' => '9784048930598', 'email' => 'takahashi@example.com', 'rating' => 4, 'comment' => 'やや厳格な印象もありますが参考になりました。'],

            ['isbn' => '9784478025819', 'email' => 'suzuki@example.com', 'rating' => 4, 'comment' => '対話形式で読みやすく、考え方が整理できました。'],
            ['isbn' => '9784478025819', 'email' => 'sato@example.com', 'rating' => 5, 'comment' => '人間関係の悩みへの新しい視点をもらえました。'],

            ['isbn' => '9784163902302', 'email' => 'tanaka@example.com', 'rating' => 3, 'comment' => '静かな筆致で淡々と進む物語でした。'],
            ['isbn' => '9784163902302', 'email' => 'takahashi@example.com', 'rating' => 4, 'comment' => '芸人同士の関係性の描写が印象的でした。'],

            ['isbn' => '9784822289607', 'email' => 'yamada@example.com', 'rating' => 5, 'comment' => '思い込みを見直すきっかけになる良書でした。'],
            ['isbn' => '9784822289607', 'email' => 'sato@example.com', 'rating' => 3, 'comment' => 'データの見方は参考になりましたが、内容はやや硬めでした。'],

            ['isbn' => '9784822251468', 'email' => 'suzuki@example.com', 'rating' => 4, 'comment' => '物流の歴史がこんなに面白いとは思いませんでした。'],
            ['isbn' => '9784822251468', 'email' => 'tanaka@example.com', 'rating' => 4, 'comment' => '経済史としても読み応えがありました。'],
        ];

        $booksByIsbn = Book::whereIn('isbn', collect($reviews)->pluck('isbn')->unique())
            ->get()
            ->keyBy('isbn');

        foreach ($reviews as $data) {
            $booksByIsbn[$data['isbn']]->reviews()->create([
                'user_id' => $users[$data['email']]->id,
                'rating' => $data['rating'],
                'comment' => $data['comment'],
            ]);
        }
    }
}
