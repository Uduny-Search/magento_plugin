<?php
/**
 * External URL Column for Export List Grid
 *
 * Adds the public product-feed URL (`/uduny/export/{slug}`) to each row, so the
 * admin can copy it and hand it to the Uduny indexer.
 */

declare(strict_types=1);

namespace UnusualDope\Uduny\Ui\Component\Listing\Column;

use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Ui\Component\Listing\Columns\Column;

class ExportUrl extends Column
{
    /**
     * @var StoreManagerInterface
     */
    private StoreManagerInterface $storeManager;

    /**
     * Constructor
     *
     * @param ContextInterface $context
     * @param UiComponentFactory $uiComponentFactory
     * @param StoreManagerInterface $storeManager
     * @param array $components
     * @param array $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        StoreManagerInterface $storeManager,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);
        $this->storeManager = $storeManager;
    }

    /**
     * Prepare data source
     *
     * Adds the resolved external feed URL to each row as `export_url`.
     *
     * @param array $dataSource
     * @return array
     */
    public function prepareDataSource(array $dataSource): array
    {
        if (isset($dataSource['data']['items'])) {
            foreach ($dataSource['data']['items'] as &$item) {
                $slug = trim((string) ($item['slug'] ?? ''));
                if ($slug === '') {
                    $item['export_url'] = '';
                    continue;
                }

                $storeId = isset($item['store_id']) ? (int) $item['store_id'] : null;
                $item['export_url'] = $this->buildExportUrl($slug, $storeId);
            }
        }

        return $dataSource;
    }

    /**
     * Build the public export feed URL for a slug, resolved against the store base URL.
     *
     * @param string $slug
     * @param int|null $storeId
     * @return string
     */
    private function buildExportUrl(string $slug, ?int $storeId): string
    {
        try {
            $store = $this->storeManager->getStore($storeId ?: null);
        } catch (\Exception $e) {
            $store = $this->storeManager->getDefaultStoreView();
        }

        $baseUrl = $store ? (string) $store->getBaseUrl() : '';

        return rtrim($baseUrl, '/') . '/uduny/export/' . rawurlencode($slug);
    }
}
