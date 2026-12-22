<?php

declare(strict_types=1);

namespace UnusualDope\Uduny\Model;

use Magento\Checkout\Model\Session;

class ConversionEvents
{
    private Session $session;

    public function __construct(Session $session)
    {
        $this->session = $session;
    }

    public function bind($searchSession): void
    {
        if (is_string($searchSession) && preg_match('/\A[a-zA-Z0-9]{40}\z/', $searchSession)) {
            $this->session->setData('uduny_search_session', $searchSession);
        }
    }

    public function enqueue(array $event): void
    {
        $searchSession = $this->session->getData('uduny_search_session');
        if (!$searchSession) {
            return;
        }

        if ($event['event'] === 'purchase') {
            if ($this->session->getData('uduny_last_purchase') === $event['order_id']) {
                return;
            }
            $this->session->setData('uduny_last_purchase', $event['order_id']);
        }

        // ponytail: session-scoped delivery; use a durable outbox if delivery must survive session expiry.
        $events = $this->pending();
        $event['user_session'] = $searchSession;
        $events[uniqid('event_', true)] = $event;
        $this->session->setData('uduny_conversion_events', $events);
    }

    public function pending(): array
    {
        return $this->session->getData('uduny_conversion_events') ?: [];
    }

    public function acknowledge(string $id): void
    {
        $events = $this->pending();
        if (isset($events[$id])) {
            unset($events[$id]);
            $this->session->setData('uduny_conversion_events', $events);
        }
    }
}
