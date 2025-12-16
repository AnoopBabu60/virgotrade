<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\User;
use App\Models\Asset;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use App\Events\OrderMatched;

class MatchOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public Order $order;


    /**
     * Create a new job instance.
     */
    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        DB::transaction(function () {

            $order = $this->order;

            if ($order->status != 1) return; // only open orders

            if ($order->side === 'buy') {
                // Find the first sell order where sell.price <= buy.price
                $counter = Order::where('symbol', $order->symbol)
                    ->where('side', 'sell')
                    ->where('status', 1)
                    ->where('price', '<=', $order->price)
                    ->orderBy('created_at')
                    ->first();

                if (!$counter) return;

                $tradeAmount = $counter->amount;
                $tradePrice = $counter->price;
                $total = $tradeAmount * $tradePrice;
                $commission = $total * 0.015; // 1.5% fee

                // Deduct buyer balance
                $buyer = User::find($order->user_id);
                $buyer->balance -= $total + $commission;
                $buyer->save();

                // Deduct seller asset
                $sellerAsset = Asset::firstOrCreate([
                    'user_id' => $counter->user_id,
                    'symbol' => $counter->symbol
                ]);

                $sellerAsset->locked_amount -= $tradeAmount;
                $sellerAsset->amount -= 0; // amount already reserved
                $sellerAsset->save();

                // Credit buyer asset
                $buyerAsset = Asset::firstOrCreate([
                    'user_id' => $buyer->id,
                    'symbol' => $order->symbol
                ]);
                $buyerAsset->amount += $tradeAmount;
                $buyerAsset->save();

                // Mark orders as filled
                $order->status = 2;
                $order->save();

                $counter->status = 2;
                $counter->save();

                // Dispatch event
                event(new OrderMatched($order, $counter, $tradeAmount, $tradePrice, $commission));

            } elseif ($order->side === 'sell') {
                // Find the first buy order where buy.price >= sell.price
                $counter = Order::where('symbol', $order->symbol)
                    ->where('side', 'buy')
                    ->where('status', 1)
                    ->where('price', '>=', $order->price)
                    ->orderBy('created_at')
                    ->first();

                if (!$counter) return;

                $tradeAmount = $order->amount;
                $tradePrice = $counter->price;
                $total = $tradeAmount * $tradePrice;
                $commission = $total * 0.015;

                // Deduct buyer balance
                $buyer = User::find($counter->user_id);
                $buyer->balance -= $total + $commission;
                $buyer->save();

                // Deduct seller asset
                $seller = User::find($order->user_id);
                $sellerAsset = Asset::firstOrCreate([
                    'user_id' => $seller->id,
                    'symbol' => $order->symbol
                ]);
                $sellerAsset->locked_amount -= $tradeAmount;
                $sellerAsset->amount -= 0;
                $sellerAsset->save();

                // Credit buyer asset
                $buyerAsset = Asset::firstOrCreate([
                    'user_id' => $buyer->id,
                    'symbol' => $order->symbol
                ]);
                $buyerAsset->amount += $tradeAmount;
                $buyerAsset->save();

                // Mark orders as filled
                $order->status = 2;
                $order->save();

                $counter->status = 2;
                $counter->save();

                // Dispatch event
                event(new OrderMatched($order, $counter, $tradeAmount, $tradePrice, $commission));
            }

        });
    }
}
