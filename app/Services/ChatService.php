<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Listing;
use App\Models\Message;
use App\Models\User;
use App\Notifications\ActivityNotification;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * F16 messaging: one thread per (listing, buyer). Sending saves the message in a transaction, then (after the
 * commit) tells the other student live (LiveUpdates) and leaves one stored notification (F17) per unread thread.
 * Opening a thread marks what the other student wrote as read.
 */
class ChatService
{
    public function __construct(
        private readonly LiveUpdates $live,
        private readonly NotificationService $notifications,
    ) {}

    /** The buyer's thread on this listing: the one they already have, or a new one. */
    public function start(User $buyer, Listing $listing): Conversation
    {
        $find = fn () => Conversation::query()->where('listing_id', $listing->id)->where('buyer_id', $buyer->id)->first();

        // Going back to an existing thread is always fine, even after the listing was sold.
        if ($existing = $find()) {
            return $existing;
        }

        Gate::forUser($buyer)->authorize('start', [Conversation::class, $listing]);

        try {
            return DB::transaction(fn () => Conversation::query()->create([
                'listing_id' => $listing->id,
                'buyer_id' => $buyer->id,
                'seller_id' => $listing->user_id,
            ]));
        } catch (QueryException $e) {
            // Two taps at once: the unique (listing, buyer) index let only one thread through.
            if ($e->getCode() === '23505' && ($existing = $find())) {
                return $existing;
            }

            throw $e;
        }
    }

    public function send(Conversation $conversation, User $sender, string $body): Message
    {
        Gate::forUser($sender)->authorize('send', $conversation);

        $message = DB::transaction(function () use ($conversation, $sender, $body) {
            $message = $conversation->messages()->make(['body' => trim($body)]);
            $message->sender()->associate($sender)->save();
            $conversation->forceFill(['last_message_at' => $message->created_at])->save();

            return $message;
        });

        $this->tell($conversation, $sender, $message);

        return $message;
    }

    /** The reader opened the thread: what the other student wrote is now read, and the matching alert too. */
    public function markRead(Conversation $conversation, User $reader): void
    {
        $read = Message::query()
            ->where('conversation_id', $conversation->id)
            ->where('sender_id', '!=', $reader->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $reader->unreadNotifications()
            ->where('type', ActivityNotification::class)
            ->where('data->key', $this->key($conversation))
            ->update(['read_at' => now()]);

        if ($read > 0) {
            // The writer's open page shows "Seen"; the reader's other tabs lose their badge.
            $this->live->user($this->otherParty($conversation, $reader), ['chat:'.$conversation->id]);
            $this->live->user($reader, ['chats']);
        }
    }

    public function otherParty(Conversation $conversation, User $user): User
    {
        $conversation->loadMissing(['buyer', 'seller']);

        return $user->id === $conversation->buyer_id ? $conversation->seller : $conversation->buyer;
    }

    /** Live and stored: the other student sees the message at once; the alert is stored once per unread thread. */
    private function tell(Conversation $conversation, User $sender, Message $message): void
    {
        $conversation->loadMissing(['listing', 'buyer', 'seller']);

        $to = $this->otherParty($conversation, $sender);
        $url = route('conversations.show', $conversation);
        $preview = Str::limit($message->body, 80);

        // The alert is stored first so the navbar counts sent next already include it.
        $this->notifications->notify(
            $to, 'message', "New message from {$sender->name}", "About {$conversation->listing->title}: {$preview}", $url,
            toast: false, email: true, key: $this->key($conversation), // emailed only if still unread after a few minutes
        );

        $topics = ['chat:'.$conversation->id, 'chats'];
        $this->live->user($to, $topics, "{$sender->name}: {$preview}", $url);
        $this->live->user($sender, $topics); // their other tabs
    }

    private function key(Conversation $conversation): string
    {
        return 'conversation:'.$conversation->id;
    }
}
