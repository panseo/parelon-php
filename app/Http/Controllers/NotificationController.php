<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(): View
    {
        $notifications = auth()->user()->appNotifications()
            ->with('subject')
            ->latest('created_at')
            ->limit(50)
            ->get();

        return view('notifications.index', ['notifications' => $notifications]);
    }

    public function markRead(Notification $notification): RedirectResponse
    {
        abort_unless($notification->member_id === auth()->id(), 403);

        $notification->update(['read_at' => now()]);

        return redirect()->route('notifications.index');
    }
}
