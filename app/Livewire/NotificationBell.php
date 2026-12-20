<?php

namespace App\Livewire;

use App\Notifications\SystemNotification;
use Livewire\Component;

/**
 * Bell with unread count, dropdown and toasts. New notifications arrive
 * instantly over the user's private channel (Reverb); without WebSockets
 * (e.g. shared hosting) the bell polls and still shows a toast.
 */
class NotificationBell extends Component
{
    public ?string $since = null;

    public bool $dark = false;

    public function mount(bool $dark = false): void
    {
        $this->dark = $dark;
        $this->since = auth()->user()?->notifications()->max('created_at') ?? now()->toDateTimeString();
    }

    public function getListeners(): array
    {
        $id = auth()->id();

        return $id ? ["echo-private:App.Models.User.{$id},.system.notification" => 'checkNew'] : [];
    }

    /** Toast every notification that arrived since the last check (max 3). */
    public function checkNew(): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }
        $new = $user->notifications()->where('created_at', '>', $this->since)->latest()->take(3)->get();
        if ($new->isEmpty()) {
            return;
        }
        $this->since = $new->max('created_at')->toDateTimeString();
        foreach ($new->reverse() as $n) {
            $p = SystemNotification::present($n);
            $this->dispatch('toast', type: $p['level'] === 'danger' ? 'error' : 'success', message: $p['title'].($p['body'] ? ' — '.$p['body'] : ''));
        }
        $this->dispatch('notifications-updated');
    }

    public function open(string $id)
    {
        $n = auth()->user()->notifications()->findOrFail($id);
        $n->markAsRead();
        $url = $n->data['url'] ?? null;

        return $url ? $this->redirect($url) : null;
    }

    public function markAllRead(): void
    {
        auth()->user()->unreadNotifications->markAsRead();
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.notification-bell', [
            'unread' => $user ? $user->unreadNotifications()->count() : 0,
            'items' => $user ? $user->notifications()->take(8)->get()->map(fn ($n) => ['id' => $n->id, 'read' => (bool) $n->read_at, 'at' => $n->created_at] + SystemNotification::present($n)) : collect(),
            'allUrl' => $user?->hasRole('customer') ? route('account.notifications') : null,
        ]);
    }
}
