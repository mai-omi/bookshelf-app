<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Seeder;

class FavoriteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all()->keyBy('email');
        $booksByTitle = Book::all()->keyBy('title');

        // 各ユーザーに3〜5冊のお気に入りを設定する。
        $favorites = [
            'yamada@example.com' => ['吾輩は猫である', 'リーダブルコード', 'サピエンス全史', '火花', 'コンテナ物語'],
            'suzuki@example.com' => ['人を動かす', '坊っちゃん', '嫌われる勇気'],
            'tanaka@example.com' => ['吾輩は猫である', '7つの習慣', 'Clean Code', 'FACTFULNESS'],
            'sato@example.com' => ['人を動かす', 'リーダブルコード', '坊っちゃん', '火花', 'コンテナ物語'],
            'takahashi@example.com' => ['7つの習慣', 'サピエンス全史', '嫌われる勇気'],
        ];

        foreach ($favorites as $email => $titles) {
            $bookIds = collect($titles)->map(fn ($title) => $booksByTitle[$title]->id);

            $users[$email]->favoriteBooks()->syncWithoutDetaching($bookIds);
        }
    }
}
