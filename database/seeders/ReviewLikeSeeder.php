<?php

namespace Database\Seeders;

use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewLikeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::orderBy('id')->get();
        $reviews = Review::orderBy('id')->get();

        foreach ($reviews as $index => $review) {
            // 各レビューに0〜3人のユーザーがいいねする（投稿者自身は除く）。
            $likeCount = $index % 4;

            if ($likeCount === 0) {
                continue;
            }

            $candidates = $users->reject(fn (User $user) => $user->id === $review->user_id)->values();

            // 常に同じ組み合わせにならないよう、インデックスに応じて候補をずらして選ぶ。
            $likerIds = $candidates
                ->concat($candidates)
                ->slice($index % $candidates->count(), $likeCount)
                ->pluck('id');

            $review->likedByUsers()->syncWithoutDetaching($likerIds);
        }
    }
}
