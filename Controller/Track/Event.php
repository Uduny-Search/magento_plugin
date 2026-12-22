<?php

declare(strict_types=1);

namespace UnusualDope\Uduny\Controller\Track;

use UnusualDope\Uduny\Model\ConversionEvents;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Data\Form\FormKey\Validator;
use UnusualDope\Uduny\Model\Config;

class Event implements HttpPostActionInterface
{
    private RequestInterface $request;
    private JsonFactory $jsonFactory;
    private Validator $formKeyValidator;
    private ConversionEvents $events;
    private Config $config;

    public function __construct(
        RequestInterface $request,
        JsonFactory $jsonFactory,
        Validator $formKeyValidator,
        ConversionEvents $events,
        Config $config
    ) {
        $this->request = $request;
        $this->jsonFactory = $jsonFactory;
        $this->formKeyValidator = $formKeyValidator;
        $this->events = $events;
        $this->config = $config;
    }

    public function execute(): Json
    {
        $result = $this->jsonFactory->create();
        if (!$this->config->isEnabled() || !$this->formKeyValidator->validate($this->request)) {
            return $result->setHttpResponseCode(403)->setData([]);
        }

        $this->events->bind($this->request->getParam('user_session'));
        $ack = $this->request->getParam('ack');
        if (is_string($ack)) {
            $this->events->acknowledge($ack);
        }

        return $result->setHeader('Cache-Control', 'no-store', true)->setData((object) $this->events->pending());
    }
}
