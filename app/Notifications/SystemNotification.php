<?php

namespace App\Notifications;

use App\Enums\OrderStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * One notification type for every event in the system.
 *
 * It is stored language-neutral (a translation key + parameters), so each
 * reader sees it in their own language, and it is pushed in real time on
 * the user's private channel (bell + toast).
 */
class SystemNotification extends Notification
{
    use Queueable;

    /** Keys that are also e-mailed to customers when mail notifications are on. */
    private const MAILABLE = ['order_placed', 'order_status', 'courier_assigned', 'subscription_started', 'subscription_cancelled'];

    public function __construct(
        public string $key,
        public array $params = [],
        public ?string $url = null,
        public string $level = 'info',   // info | success | warning | danger
    ) {}

    public function via(object $notifiable): array
    {
        $via = ['database', 'broadcast'];
        if (config('foodtech.notifications.mail') && in_array($this->key, self::MAILABLE, true) && ! empty($notifiable->email)) {
            $via[] = 'mail';
        }

        return $via;
    }

    public function broadcastType(): string
    {
        return 'system.notification';
    }

    public function toArray(object $notifiable): array
    {
        [$title, $body] = self::render($this->key, $this->params, 'en');

        return ['key' => $this->key, 'params' => $this->params, 'url' => $this->url, 'level' => $this->level, 'title' => $title, 'body' => $body];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        [$title, $body] = self::render($this->key, $this->params, $this->localeFor($notifiable));

        return new BroadcastMessage(['id' => $this->id, 'title' => $title, 'body' => $body, 'url' => $this->url, 'level' => $this->level]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = $this->localeFor($notifiable);
        [$title, $body] = self::render($this->key, $this->params, $locale);
        $mail = (new MailMessage)->subject($title)->line($body);

        return $this->url ? $mail->action(__('View', [], $locale), $this->url) : $mail;
    }

    private function localeFor(object $notifiable): string
    {
        return method_exists($notifiable, 'preferredLocale') ? $notifiable->preferredLocale() : app()->getLocale();
    }

    /**
     * Title and body in a language. Status values and catalogue types are
     * translated too, so a stored notification reads well in any language.
     *
     * @return array{0: string, 1: string}
     */
    public static function render(string $key, array $params, ?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $p = $params;
        if (isset($p['status']) && ($s = OrderStatus::tryFrom((string) $p['status']))) {
            // Enum texts follow the app locale, so render them in the reader's locale.
            $current = app()->getLocale();
            app()->setLocale($locale);
            [$p['status'], $p['message']] = [$s->label(), $s->customerMessage()];
            app()->setLocale($current);
        }
        foreach (['type', 'reason', 'action', 'state', 'slot'] as $k) {
            if (isset($p[$k])) {
                $p[$k] = __("notifications.words.{$p[$k]}", [], $locale);
            }
        }
        // Catalogue names in the reader's language.
        if (isset($p['ingredient_id']) && ($i = \App\Models\Ingredient::query()->find($p['ingredient_id']))) {
            $p['ingredient'] = $i->localized('name', $locale);
        }
        if (isset($p['package_id']) && ($pk = \App\Models\MealPackage::query()->find($p['package_id']))) {
            $p['package'] = $pk->localized('name', $locale);
        }
        if (isset($p['date'])) {
            try {
                $p['date'] = \Carbon\Carbon::parse($p['date'])->locale($locale)->isoFormat('dddd D MMMM');
            } catch (\Throwable) {
            }
        }
        if (isset($p['total_cents'])) {
            $p['total'] = money((int) $p['total_cents'], null, $locale);
        }
        $p = array_map(fn ($v) => is_scalar($v) ? (string) $v : '', $p);

        return [__("notifications.$key.title", $p, $locale), __("notifications.$key.body", $p, $locale)];
    }

    /** Title, body, url and level of a stored notification, in the current language. */
    public static function present(DatabaseNotification $n): array
    {
        $d = $n->data;
        if (! empty($d['key'])) {
            [$title, $body] = self::render($d['key'], $d['params'] ?? []);
        } else {
            [$title, $body] = [$d['title'] ?? __('Update'), $d['body'] ?? ''];
        }

        return ['title' => $title, 'body' => $body, 'url' => $d['url'] ?? null, 'level' => $d['level'] ?? 'info'];
    }
}
