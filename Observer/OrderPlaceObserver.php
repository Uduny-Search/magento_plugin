<?php

declare(strict_types=1);

namespace UnusualDope\Uduny\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use UnusualDope\Uduny\Model\Config;
use UnusualDope\Uduny\Model\ConversionEvents;
use UnusualDope\Uduny\Model\Logger;

class OrderPlaceObserver implements ObserverInterface
{
    private Config $config;
    private ConversionEvents $events;
    private Logger $logger;

    public function __construct(Config $config, ConversionEvents $events, Logger $logger)
    {
        $this->config = $config;
        $this->events = $events;
        $this->logger = $logger;
    }

    public function execute(Observer $observer): void
    {
        try {
            $order = $observer->getEvent()->getOrder();
            if (!$order || !$order->getId() || !$this->config->isEnabled((int) $order->getStoreId())) {
                return;
            }
            $items = [];
            foreach ($order->getAllVisibleItems() as $item) {
                $items[] = [
                    'product_id' => (int) $item->getProductId(),
                    'product_name' => $item->getName(),
                    'quantity' => (float) $item->getQtyOrdered(),
                    'price' => (float) $item->getPrice(),
                ];
            }
            if (!$items) {
                return;
            }
            $this->events->enqueue([
                'event' => 'purchase',
                'order_id' => (string) $order->getIncrementId(),
                'total_amount' => (float) $order->getGrandTotal(),
                'total_quantity' => array_sum(array_column($items, 'quantity')),
                'data' => $items,
            ]);
        } catch (\Exception $exception) {
            $this->logger->error('Conversion tracking failed: ' . $exception->getMessage());
        }
    }
}
