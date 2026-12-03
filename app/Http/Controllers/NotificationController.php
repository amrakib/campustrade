<?php

namespace App\Http\Controllers;

use App\Services\LiveUpdates;
use App\Services\NotificationPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** F17: the notification centre. A student only ever sees and changes their own notifications. */
class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationPresenter $presenter,
        private readonly LiveUpdates $live,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';

        $notifications = ($filter === 'unread' ? $user->unreadNotifications() : $user->notifications())
            ->paginate(15)
            ->withQueryString();

        return view('notifications.index', [
            'notifications' => $notifications,
            'filter' => $filter,
            'presenter' => $this->presenter,
            'unread' => $user->unreadNotifications()->count(),
        ]);
    }

    /** Mark one read and go where it points (or back to the list). */
    public function read(Request $request, string $notification): RedirectResponse
    {
        $found = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $found->markAsRead();

        $this->live->user($request->user(), ['notifications']); // their other tabs

        return redirect()->to($this->presenter->present($found)['url'] ?? route('notifications.index'));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        $this->live->user($request->user(), ['notifications']);

        return redirect()->route('notifications.index')->with('status', 'All caught up.');
    }
}
