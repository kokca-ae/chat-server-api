<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class MessageController extends Controller
{
    /**
     * Add a new message to a chat.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function add(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'chat' => 'required|exists:chats,id',
                'author' => 'required|exists:users,id',
                'type' => 'required|in:text,image,images',
                'content' => 'required|string',
                'ext' => 'required_if:type,image,images|string|in:jpg,jpeg,png,gif,webp',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation failed',
                    'messages' => $validator->errors()
                ], 422);
            }

            // Verify that user is in the chat
            $chat = Chat::findOrFail($request->input('chat'));
            $userId = $request->input('author');
            
            if (!$chat->users()->where('user_id', $userId)->exists()) {
                return response()->json([
                    'error' => 'User is not a member of this chat'
                ], 403);
            }

            $content = $request->input('content');
            $contentType = strtoupper($request->input('type'));
            
            // Normalize type
            if ($contentType === 'IMAGES') {
                $contentType = 'IMAGE';
            }

            // Handle image upload
            if ($contentType === 'IMAGE') {
                $content = $this->handleImageUpload(
                    $request->input('content'),
                    $request->input('ext', 'png')
                );
            }

            $message = Message::create([
                'chat_id' => $request->input('chat'),
                'author_id' => $userId,
                'content_type' => $contentType,
                'content' => $content,
            ]);

            // Clear cache for this chat and user chats
            Cache::forget("chat_messages_{$request->input('chat')}");
            Cache::forget("user_chats_{$userId}");

            return response()->json([
                'id' => $message->id
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to create message',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get messages for a specific chat.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function get(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'chat' => 'required|exists:chats,id',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation failed',
                    'messages' => $validator->errors()
                ], 422);
            }

            $chatId = $request->input('chat');

            // Cache key for chat messages
            $cacheKey = "chat_messages_{$chatId}";

            // Try to get from cache (5 minutes TTL)
            $messages = Cache::remember($cacheKey, 300, function () use ($chatId) {
                return Message::where('chat_id', $chatId)
                    ->with('author')
                    ->orderBy('created_at', 'asc')
                    ->get()
                    ->map(function ($message) {
                        return [
                            'id' => $message->id,
                            'chat_id' => $message->chat_id,
                            'author' => [
                                'id' => $message->author->id,
                                'username' => $message->author->username,
                            ],
                            'content_type' => $message->content_type,
                            'content' => $message->content,
                            'created_at' => $message->created_at,
                        ];
                    });
            });

            return response()->json($messages, 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to retrieve messages',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Handle image upload from Base64.
     *
     * @param string $base64Content
     * @param string $extension
     * @return string
     * @throws \Exception
     */
    private function handleImageUpload(string $base64Content, string $extension): string
    {
        // Decode base64
        $imageData = base64_decode($base64Content, true);
        
        if ($imageData === false) {
            throw new \Exception('Invalid base64 image data');
        }

        // Validate size (100MB max)
        $maxSize = config('app.max_image_size', 104857600);
        if (strlen($imageData) > $maxSize) {
            throw new \Exception('Image size exceeds 100MB limit');
        }

        // Create directory structure: uploads/year/month/day
        $now = now();
        $directory = sprintf(
            'uploads/%d/%d/%d',
            $now->year,
            $now->month,
            $now->day
        );

        // Create unique filename
        $filename = Str::uuid() . '.' . $extension;
        $path = $directory . '/' . $filename;

        // Ensure directory exists
        $fullDirectory = base_path($directory);
        if (!file_exists($fullDirectory)) {
            mkdir($fullDirectory, 0755, true);
        }

        // Save file
        $fullPath = base_path($path);
        if (file_put_contents($fullPath, $imageData) === false) {
            throw new \Exception('Failed to save image file');
        }

        return $path;
    }
}
