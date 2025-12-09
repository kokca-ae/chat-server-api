<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ChatController extends Controller
{
    /**
     * Create a new chat.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function add(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:chats,name',
                'users' => 'required|array|min:1',
                'users.*' => 'required|exists:users,id',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation failed',
                    'messages' => $validator->errors()
                ], 422);
            }

            DB::beginTransaction();

            $chat = Chat::create([
                'name' => $request->input('name'),
            ]);

            // Attach users to chat
            $chat->users()->attach($request->input('users'));

            DB::commit();

            return response()->json([
                'id' => $chat->id
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Failed to create chat',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get chats for a specific user.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function get(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'user' => 'required|exists:users,id',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation failed',
                    'messages' => $validator->errors()
                ], 422);
            }

            $userId = $request->input('user');

            // Cache key for user chats
            $cacheKey = "user_chats_{$userId}";

            // Try to get from cache (5 minutes TTL)
            $chats = Cache::remember($cacheKey, 300, function () use ($userId) {
                $user = User::findOrFail($userId);

                return $user->chats()
                    ->with(['users', 'latestMessage'])
                    ->get()
                    ->map(function ($chat) {
                        return [
                            'id' => $chat->id,
                            'name' => $chat->name,
                            'users' => $chat->users->map(function ($user) {
                                return [
                                    'id' => $user->id,
                                    'username' => $user->username,
                                    'created_at' => $user->created_at,
                                ];
                            }),
                            'created_at' => $chat->created_at,
                            'last_message_at' => $chat->latestMessage?->created_at,
                        ];
                    })
                    ->sortByDesc('last_message_at')
                    ->values();
            });

            return response()->json($chats, 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to retrieve chats',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
