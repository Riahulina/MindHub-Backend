<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        return UserNotification::where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->paginate(20);
    }

    public function unreadCount(Request $request)
    {
        return ['count' => UserNotification::where('user_id', $request->user()->id)->whereNull('read_at')->count()];
    }

    public function markRead(Request $request, int $id)
    {
        UserNotification::where('user_id', $request->user()->id)->whereKey($id)->whereNull('read_at')->update(['read_at' => now()]);

        return response()->noContent();
    }

    public function readAll(Request $request)
    {
        UserNotification::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return response()->noContent();
    }
}
