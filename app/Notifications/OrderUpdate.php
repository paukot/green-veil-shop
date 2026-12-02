<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Order;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * An in-app message about one of the customer's orders, shown under the header bell and on
 * the account notifications page. The shop sends no email, so this is the customer's receipt.
 */
class OrderUpdate extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $kind,
        public string $orderPublicId,
        public string $orderNumber,
        public string $title,
        public string $body,
    ) {
        $this->afterCommit();
    }

    public static function for(Order $order, string $kind, string $title, string $body): self
    {
        return new self($kind, $order->public_id, $order->number, $title, $body);
    }

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{kind: string, order_public_id: string, order_number: string, title: string, body: string}
     */
    public function toArray(User $notifiable): array
    {
        return [
            'kind' => $this->kind,
            'order_public_id' => $this->orderPublicId,
            'order_number' => $this->orderNumber,
            'title' => $this->title,
            'body' => $this->body,
        ];
    }
}
