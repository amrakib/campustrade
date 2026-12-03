<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Listing;
use App\Models\Message;
use App\Services\ChatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** F16: the inbox, opening a thread from a listing, and reading a thread. Rules live in ConversationPolicy. */
class ConversationController extends Controller
{
    public function __construct(private readonly ChatService $chat) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $tab = in_array($request->query('tab'), ['buying', 'selling'], true) ? $request->query('tab') : 'all';

        // Plain subqueries (not the ordered messages() relation), so PostgreSQL is happy with the counts.
        $conversations = Conversation::query()
            ->select('conversations.*')
            ->when($tab === 'all', fn ($q) => $q->where(fn ($q) => $q->where('buyer_id', $user->id)->orWhere('seller_id', $user->id)))
            ->when($tab !== 'all', fn ($q) => $q->where($tab === 'buying' ? 'buyer_id' : 'seller_id', $user->id))
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('messages')->whereColumn('messages.conversation_id', 'conversations.id')) // a thread appears once someone has written in it
            ->addSelect([
                'last_body' => Message::query()->select('body')->whereColumn('conversation_id', 'conversations.id')->latest('id')->limit(1),
                'last_sender_id' => Message::query()->select('sender_id')->whereColumn('conversation_id', 'conversations.id')->latest('id')->limit(1),
                'unread_count' => Message::query()->selectRaw('count(*)')->whereColumn('conversation_id', 'conversations.id')->whereNull('read_at')->where('sender_id', '!=', $user->id),
            ])
            ->with(['listing.images', 'buyer', 'seller'])
            ->orderByDesc('last_message_at')
            ->paginate(20)
            ->withQueryString();

        return view('chat.index', ['conversations' => $conversations, 'tab' => $tab]);
    }

    /** "Message seller" on a listing: go to the thread, creating it the first time. */
    public function start(Request $request, Listing $listing): RedirectResponse
    {
        $conversation = $this->chat->start($request->user(), $listing);

        return redirect()->route('conversations.show', $conversation);
    }

    public function show(Request $request, Conversation $conversation): View
    {
        Gate::authorize('view', $conversation);

        // Before the page is drawn, so its navbar already shows the lower count.
        $this->chat->markRead($conversation, $request->user());

        $conversation->load(['listing.images', 'buyer', 'seller']);
        $conversation->setRelation('messages', $conversation->messages()->reorder()->latest('id')->limit(200)->get()->reverse()->values());

        return view('chat.show', [
            'conversation' => $conversation,
            'other' => $this->chat->otherParty($conversation, $request->user()),
        ]);
    }
}
