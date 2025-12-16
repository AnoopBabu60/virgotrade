<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use App\Models\Order;

class OrderMatched implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public Order $order;
    public Order $counter;
    public float $tradeAmount;
    public float $tradePrice;
    public float $commission;

    public function __construct(Order $order, Order $counter, float $tradeAmount, float $tradePrice, float $commission)
    {
        $this->order = $order;
        $this->counter = $counter;
        $this->tradeAmount = $tradeAmount;
        $this->tradePrice = $tradePrice;
        $this->commission = $commission;
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('private-user.' . $this->order->user_id),
            new PrivateChannel('private-user.' . $this->counter->user_id),
        ];
    }

    public function broadcastWith(): array
    {
        return [
            'order_id' => $this->order->id,
            'counter_id' => $this->counter->id,
            'tradeAmount' => $this->tradeAmount,
            'tradePrice' => $this->tradePrice,
            'commission' => $this->commission,
        ];
    }
}
