<?php

namespace App\Actions;

use App\Models\GiftBox;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OpenGiftBox
{
    /**
     * Open today's gift box of the user (once a day) and add the shells to
     * the wallet. Normal and silver boxes give shells only; golden boxes
     * (every 7th day in a row) give the same amount of ranking points too.
     *
     * @param  int|null  $roll  A number between 1 and 100; random when not given.
     */
    public function handle(User $user, ?int $roll = null): GiftBox
    {
        return DB::transaction(function () use ($user, $roll): GiftBox {
            User::whereKey($user->getKey())->lockForUpdate()->first();

            $todayBox = GiftBox::where('user_id', $user->id)->whereDate('opened_on', today())->first();

            if ($todayBox) {
                return $todayBox;
            }

            $yesterdayBox = GiftBox::where('user_id', $user->id)->whereDate('opened_on', today()->subDay())->first();
            $streak = ($yesterdayBox?->streak ?? 0) + 1;
            $tier = GiftBox::tierForStreak($streak);
            $golden = $tier === 'gold';
            $shells = GiftBox::rewardFor($roll ?? random_int(1, 100), $tier);

            $box = GiftBox::create([
                'user_id' => $user->id,
                'opened_on' => today(),
                'shells' => $shells,
                'is_golden' => $golden,
                'tier' => $tier,
                'streak' => $streak,
            ]);

            $golden ? $user->earnShells($shells) : $user->increment('total_shells', $shells);

            return $box;
        });
    }
}
