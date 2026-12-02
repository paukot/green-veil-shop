<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The customer's in-app inbox. Notifications are always looked up through the signed-in
 * user's own relation, so another customer's id is simply not found.
 */
class NotificationController extends Controller
{
    const int PER_PAGE = 20;

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $notifications = $user->notifications()->latest()->paginate(self::PER_PAGE);

        // Not "notifications": that name is the shared unread count the header reads.
        return Inertia::render('Account/Notifications', [
            'inbox' => [
                'data' => $notifications->getCollection()
                    ->map(fn (DatabaseNotification $notification): array => self::present($notification))
                    ->all(),
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'total' => $notifications->total(),
                'links' => $notifications->linkCollection()->all(),
            ],
        ]);
    }

    /** Mark one notification read and open what it is about: an order, or a reviewed product. */
    public function read(Request $request, string $notification): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var DatabaseNotification $record */
        $record = $user->notifications()->findOrFail($notification);
        $record->markAsRead();

        $orderPublicId = $record->data['order_public_id'] ?? null;
        $productSlug = $record->data['product_slug'] ?? null;

        return match (true) {
            is_string($orderPublicId) => to_route('account.orders.show', ['order' => $orderPublicId]),
            is_string($productSlug) => to_route('products.show', ['product' => $productSlug]),
            default => back(),
        };
    }

    public function readAll(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }

    /**
     * @return array{id: string, kind: string|null, title: string, body: string, order_number: string|null, read: bool, created_at: string|null}
     */
    private static function present(DatabaseNotification $notification): array
    {
        /** @var array<string, mixed> $data */
        $data = $notification->data;

        return [
            'id' => (string) $notification->id,
            'kind' => isset($data['kind']) && is_string($data['kind']) ? $data['kind'] : null,
            'title' => (string) ($data['title'] ?? 'Update'),
            'body' => (string) ($data['body'] ?? ''),
            'order_number' => isset($data['order_number']) && is_string($data['order_number']) ? $data['order_number'] : null,
            'read' => $notification->read_at !== null,
            'created_at' => $notification->created_at?->toISOString(),
        ];
    }
}
