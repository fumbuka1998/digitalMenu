<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Concerns\AuthorizesWorkspacePermissions;
use App\Http\Controllers\Controller;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    use AuthorizesWorkspacePermissions;

    public function index(TenantContext $context): View
    {
        $this->authorizePermission('subscriptions.view');

        $tenant = $context->tenant();
        $user = auth()->user();

        $notifications = $user->notifications()
            ->latest()
            ->paginate(30);

        return view('restaurant.notifications.index', [
            'tenant' => $tenant,
            'notifications' => $notifications,
        ]);
    }

    public function markRead(Request $request, TenantContext $context, string $notification): RedirectResponse
    {
        $this->authorizePermission('subscriptions.view');

        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        if (! $item->read_at) {
            $item->markAsRead();
        }

        $url = $item->data['url'] ?? null;
        if (is_string($url) && str_starts_with($url, '/'.$context->tenant()->slug.'/')) {
            return redirect()->to($url);
        }

        return redirect()->to('/'.$context->tenant()->slug.'/notifications');
    }

    public function markAllRead(Request $request, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('subscriptions.view');

        $request->user()->unreadNotifications->markAsRead();

        return redirect()
            ->to('/'.$context->tenant()->slug.'/notifications')
            ->with('status', 'All notifications marked as read.');
    }
}
