<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use DB;
use App\Models\Order;
use App\Models\User;
use App\Models\Asset;
use App\Jobs\MatchOrderJob;

class OrderController extends Controller
{
    public function orderbook(Request $request)
    {
        $symbol = $request->symbol;
        $userId = $request->query('user_id');

        if ($userId) {
            // Return user's orders
            return response()->json(
                Order::where('user_id', $userId)
                    ->where('symbol', $symbol)
                    ->orderBy('created_at', 'desc')
                    ->get()
            );
        }

        return response()->json([
            'buy' => Order::where('symbol',$symbol)
                    ->where('side','buy')
                    ->where('status',1)
                    ->orderByDesc('price')
                    ->get(),
            'sell' => Order::where('symbol',$symbol)
                    ->where('side','sell')
                    ->where('status',1)
                    ->orderBy('price')
                    ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'symbol' => 'required|string',
            'side'   => 'required|in:buy,sell',
            'price'  => 'required|numeric|min:0.00000001',
            'amount' => 'required|numeric|min:0.00000001',
        ]);

        return DB::transaction(function () use ($request) {

            $user = User::where('id', auth()->id())
                        ->lockForUpdate()
                        ->first();

            $amount = $request->amount;
            $price = $request->price;            

            if ($request->side === 'buy') {
                $cost = bcmul($request->price, $request->amount, 8);

                if ($user->balance < $cost) {
                    abort(422, 'Insufficient USD balance');
                }

                $user->balance = bcsub($user->balance, $cost, 8);
                $user->save();

            }

            if ($request->side === 'sell') {
                $asset = Asset::where('user_id', $user->id)
                    ->where('symbol', $request->symbol)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($asset->amount < $amount) {
                    abort(422, 'Insufficient asset balance');
                }

                $asset->amount = bcsub($asset->amount, $amount, 8);
                $asset->locked_amount = bcadd($asset->locked_amount, $amount, 8);
                $asset->save();
            }

            $order = Order::create([
                'user_id' => $user->id,
                'symbol'  => $request->symbol,
                'side'    => $request->side,
                'price'   => $price,
                'amount'  => $amount,
            ]);

            MatchOrderJob::dispatch($order); 

            return response()->json($order);
        });
    }


    public function cancel($id)
    {

        return DB::transaction(function () use ($id) {

            $order = Order::where('id',$id)
                ->where('user_id',auth()->id())
                ->where('status',1)
                ->lockForUpdate()
                ->firstOrFail();

            if ($order->side === 'buy') {
                auth()->user()->increment(
                    'balance',
                    bcmul($order->price, $order->amount, 8)
                );
            } else {
                Asset::where('user_id',auth()->id())
                    ->where('symbol',$order->symbol)
                    ->increment('amount', $order->amount)
                    ->decrement('locked_amount', $order->amount);
            }

            $order->update(['status'=> 3]);

            return response()->json(['success'=>true]);
        });
    }



}
