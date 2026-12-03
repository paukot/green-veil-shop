<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Models\AdminUser;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Reviews for lines of seeded delivered orders, so every review is a verified purchase.
 *
 * Most are published, some wait in the moderation queue and a few were turned down. The two
 * demo accounts write none, which leaves them something to review themselves.
 */
class ReviewSeeder extends Seeder
{
    /** @var array<int, list<array{0: string, 1: string}>> rating => [title, body] */
    private const array TEXTS = [
        5 => [
            ['My new holy grail', 'I have tried so many alternatives and nothing comes close. Absorbs quickly, no stickiness, and my skin looks calmer after two weeks.'],
            ['Worth every cent', 'Lovely texture and a subtle, natural scent. A little goes a long way, so the bottle lasts ages. Already ordered a second one.'],
            ['Gentle and effective', 'Sensitive skin here and this caused zero irritation. Redness has visibly gone down and makeup sits better on top.'],
            ['Beautiful packaging, even better formula', 'Feels like a treat every morning. Hydrating without being heavy, perfect for my combination skin.'],
            ['Glowing results', 'Friends have asked what I changed in my routine. This is it. Skin feels plump and looks healthy even on tired days.'],
        ],
        4 => [
            ['Really good, small niggle', 'Works well and feels nice on the skin. Took off a star only because the pump dispenses a bit too much at once.'],
            ['Solid everyday pick', 'Does exactly what it says. Not life-changing, but reliable and pleasant to use. Would buy again.'],
            ['Nice, takes time', 'Results came after about three weeks of daily use. Patience pays off; my skin texture is smoother now.'],
            ['Lovely but pricey', 'Great quality and a clean ingredient list. Wish it were a little cheaper, but I understand why it is not.'],
        ],
        3 => [
            ['Fine, nothing special', 'It is a decent product but I did not notice much difference compared with what I used before.'],
            ['Okay for summer', 'Too light for my dry skin in winter, but works nicely in warmer months. The scent is a bit strong for me.'],
        ],
        2 => [
            ['Not for my skin', 'Left a film that did not sink in, even after waiting. Might suit oilier skin types better than mine.'],
        ],
        1 => [
            ['Broke me out', 'Unfortunately I reacted to something in this within a few days. Stopped using it. Patch test first if you are sensitive.'],
        ],
    ];

    public function run(): void
    {
        $moderatorId = AdminUser::query()->value('id');
        $demoEmails = [config('demo.customer.email'), 'admin@example.com'];
        $now = Carbon::now();

        // Plain rows: each joins a line to its order's customer and date.
        $items = DB::table('order_items')
            ->select(['order_items.id', 'order_items.product_id', 'orders.user_id', 'orders.placed_at'])
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('users', 'users.id', '=', 'orders.user_id')
            ->where('orders.status', OrderStatus::Delivered->value)
            ->whereNotNull('order_items.product_id')
            ->whereNotIn('users.email', $demoEmails)
            ->orderBy('order_items.id')
            ->get();

        $seen = [];
        $rows = [];

        foreach ($items as $index => $item) {
            $pairKey = $item->user_id.'-'.$item->product_id;

            // Roughly two lines in three get a review, and only one per customer and product.
            if ($index % 3 === 2 || isset($seen[$pairKey])) {
                continue;
            }
            $seen[$pairKey] = true;

            $rating = match (true) {
                ($pick = ($item->id * 7) % 20) < 9 => 5,
                $pick < 15 => 4,
                $pick < 18 => 3,
                $pick < 19 => 2,
                default => 1,
            };
            [$title, $body] = self::TEXTS[$rating][$item->id % count(self::TEXTS[$rating])];

            $writtenAt = Carbon::parse($item->placed_at)->addDays(6 + $item->id % 14)->min($now->copy()->subHour());

            $statusPick = $item->id % 20;
            $status = match (true) {
                $statusPick < 2 => ReviewStatus::Pending,
                $statusPick < 3 && $rating <= 2 => ReviewStatus::Rejected,
                default => ReviewStatus::Approved,
            };

            $rows[] = [
                'product_id' => $item->product_id,
                'user_id' => $item->user_id,
                'order_item_id' => $item->id,
                'rating' => $rating,
                'title' => $title,
                'body' => $body,
                'status' => $status->value,
                'moderated_by' => $status === ReviewStatus::Pending ? null : $moderatorId,
                'moderated_at' => $status === ReviewStatus::Pending ? null : $writtenAt->copy()->addHours(5)->min($now),
                'created_at' => $writtenAt,
                'updated_at' => $writtenAt,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('reviews')->insert($chunk);
        }

        // Rows went in without model events, so build the cached ratings once here.
        Product::query()
            ->whereIn('id', array_unique(array_column($rows, 'product_id')))
            ->each(fn (Product $product) => $product->refreshRating());
    }
}
