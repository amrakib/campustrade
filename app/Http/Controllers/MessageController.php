<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendMessageRequest;
use App\Models\Conversation;
use App\Services\ChatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** F16: writing in a thread. Only its two students can; a suspended student cannot (ConversationPolicy). */
class MessageController extends Controller
{
    public function __construct(private readonly ChatService $chat) {}

    public function store(SendMessageRequest $request, Conversation $conversation): RedirectResponse
    {
        Gate::authorize('send', $conversation);

        $this->chat->send($conversation, $request->user(), $request->validated('body'));

        return redirect()->route('conversations.show', $conversation);
    }
}
