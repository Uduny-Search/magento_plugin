<?php

declare(strict_types=1);

namespace UnusualDope\Uduny\Controller\Cart;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Checkout\Model\Cart;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;

class Add implements HttpPostActionInterface
{
    public function __construct(
        private readonly RequestInterface $request,
        private readonly JsonFactory $jsonFactory,
        private readonly FormKeyValidator $formKeyValidator,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly Cart $cart,
        private readonly StoreManagerInterface $storeManager,
        private readonly ManagerInterface $eventManager,
        private readonly ResponseInterface $response
    ) {
    }

    public function execute()
    {
        $result = $this->jsonFactory->create();
        if (!$this->formKeyValidator->validate($this->request)) {
            return $result->setData(['success' => false, 'message' => 'Invalid form key'])->setHttpResponseCode(400);
        }

        $productId = (int) $this->request->getParam('product_id');
        $variantId = (int) $this->request->getParam('variant_id', 0);
        $qty = max(1, (float) $this->request->getParam('qty', 1));
        if ($productId < 1) {
            return $result->setData(['success' => false, 'message' => 'Invalid product'])->setHttpResponseCode(400);
        }

        try {
            $product = $this->productRepository->getById(
                $productId,
                false,
                (int) $this->storeManager->getStore()->getId()
            );
            $params = ['qty' => $qty];
            if ($product->getTypeId() === 'configurable') {
                if ($variantId < 1) {
                    return $result->setData(['success' => false, 'message' => 'Choose a product variant'])->setHttpResponseCode(400);
                }
                $variant = $this->productRepository->getById(
                    $variantId,
                    false,
                    (int) $this->storeManager->getStore()->getId()
                );
                $childIds = array_map(
                    static fn ($child): int => (int) $child->getId(),
                    $product->getTypeInstance()->getUsedProducts($product)
                );
                if (!in_array($variantId, $childIds, true)) {
                    return $result->setData(['success' => false, 'message' => 'Variant does not belong to product'])->setHttpResponseCode(400);
                }
                foreach ((array) $product->getTypeInstance()->getConfigurableAttributesAsArray($product) as $attribute) {
                    $code = (string) ($attribute['attribute_code'] ?? '');
                    $value = $variant->getData($code);
                    if ($code !== '' && $value !== null && $value !== '') {
                        $params['super_attribute'][(int) $attribute['attribute_id']] = $value;
                    }
                }
            }

            $this->cart->addProduct($product, $params);
            $this->cart->save();
            $this->eventManager->dispatch('checkout_cart_add_product_complete', [
                'product' => $product,
                'request' => $this->request,
                'response' => $this->response,
                'uduny_search_session' => $this->request->getParam('user_session'),
                'uduny_quantity' => $qty,
            ]);

            return $result->setData(['success' => true, 'product_id' => $productId, 'variant_id' => $variantId]);
        } catch (NoSuchEntityException | LocalizedException $exception) {
            return $result->setData(['success' => false, 'message' => $exception->getMessage()])->setHttpResponseCode(400);
        } catch (\Throwable $exception) {
            return $result->setData(['success' => false, 'message' => 'Unable to add product to cart'])->setHttpResponseCode(500);
        }
    }
}
