<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function markRead(Request $request, string $notification): JsonResponse
    {
        $request->user()->notifications()->findOrFail($notification)->markAsRead();

        return response()->json(['message' => 'Notifikasi ditandai sudah dibaca.']);
    }

    public function destroy(Request $request, string $notification): JsonResponse
    {
        $request->user()->notifications()->findOrFail($notification)->delete();

        return response()->json(['message' => 'Notifikasi dihapus.']);
    }

    public function readAll(Request $request): RedirectResponse|JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return $request->expectsJson()
            ? response()->json(['message' => 'Notifikasi ditandai sudah dibaca.'])
            : back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function clearRead(Request $request): RedirectResponse|JsonResponse
    {
        $request->user()->readNotifications()->delete();

        return $request->expectsJson()
            ? response()->json(['message' => 'Notifikasi yang sudah dibaca dihapus.'])
            : back()->with('success', 'Notifikasi yang sudah dibaca dihapus.');
    }
}
