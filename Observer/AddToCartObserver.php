<?php

declare(strict_types=1);

namespace UnusualDope\Uduny\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use UnusualDope\Uduny\Model\Config;
use UnusualDope\Uduny\Model\ConversionEvents;
use UnusualDope\Uduny\Model\Logger;

class AddToCartObserver implements ObserverInterface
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
            $product = $observer->getEvent()->getProduct();
            $request = $observer->getEvent()->getRequest();
            if (!$product || !$request || !$this->config->isEnabled((int) $product->getStoreId())) {
                return;
            }
            $this->events->bind($observer->getEvent()->getData('uduny_search_session'));
            $this->events->enqueue([
                'event' => 'add_to_cart',
                'product_id' => (int) $product->getId(),
                'product_name' => $product->getName(),
                'quantity' => (float) ($observer->getEvent()->getData('uduny_quantity') ?? $request->getParam('qty') ?? 1),
                'price' => (float) $product->getFinalPrice(),
            ]);
        } catch (\Exception $exception) {
            $this->logger->error('Conversion tracking failed: ' . $exception->getMessage());
        }
    }
}
