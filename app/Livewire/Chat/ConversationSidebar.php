<?php

namespace App\Livewire\Chat;

use Livewire\Attributes\On;
use Livewire\Component;

class ConversationSidebar extends Component
{
    public $conversations = [];

    public $searchQuery = '';

    public $currentConversationId;

    #[On('update-conversation-ui')]
    public function updateActiveConversation($conversationId)
    {
        $this->currentConversationId = $conversationId;
    }

    public function mount($currentConversationId = null)
    {
        $this->currentConversationId = $currentConversationId;
        $this->loadConversations();
    }

    #[On('refresh-conversation-list')]
    public function refreshList()
    {
        $this->loadConversations();
    }

    public function loadConversations()
    {
        $userId = auth()->id();
        $this->conversations = auth()->user()
            ->conversations()
            ->with(['latestMessage.attachments', 'participants'])
            ->withCount([
                'messages as unread_count' => function ($query) use ($userId) {
                    $query->where('user_id', '!=', $userId)
                        ->whereRaw('created_at > (SELECT COALESCE(last_read_at, "1970-01-01") FROM conversation_user WHERE conversation_id = messages.conversation_id AND user_id = ?)', [$userId]);
                },
            ])
            ->orderBy('updated_at', 'desc')
            ->get()
            ->map(function ($conv) {
                $formatted = $conv->formatForChatList();
                $formatted['latest_message'] = ($conv->latestMessage->content ?? null) ?: (($conv->latestMessage?->attachments->isNotEmpty()) ? '[Attachment]' : 'Start a conversation...');
                $formatted['is_active'] = $conv->id == $this->currentConversationId;
                $formatted['unread_count'] = $conv->unread_count;

                return $formatted;
            });
    }

    public function switchConversation($conversationId)
    {
        $this->currentConversationId = $conversationId;
        $this->loadConversations();
        $this->dispatch('conversation-switched', conversationId: $conversationId);
    }

    public function updatedSearchQuery()
    {
        // Filtering is done client-side via getFilteredConversationsProperty(); no DB query needed.
    }

    public function getFilteredConversationsProperty()
    {
        if (! $this->searchQuery) {
            return $this->conversations;
        }

        return collect($this->conversations)->filter(function ($conv) {
            return stripos($conv['name'], $this->searchQuery) !== false;
        })->values()->all();
    }

    public function render()
    {
        return view('livewire.chat.conversation-sidebar');
    }
}
