<?php

/*
 * MagePulse
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the MagePulse Proprietary EULA
 * that is bundled with this package in the file LICENSE.
 * It is also available through the world-wide-web at this URL:
 * https://magepulse.com/legal/magento-license/
 *
 * @category    MagePulse
 * @package     MagePulse_Orders
 * @copyright   Copyright (c) MagePulse (https://magepulse.com)
 * @license     https://magepulse.com/legal/magento-license/  MagePulse Proprietary EULA
 *
 */

declare(strict_types=1);

namespace MagePulse\Orders\Model\Collectors;

use MagePulse\Collector\Model\Collectors\CollectorInterface;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Store\Model\ScopeInterface;

class OrdersModel implements CollectorInterface
{
    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly StoreManagerInterface $storeManager,
    ) {
    }

    public function getData(): array
    {
        $byWebsite = [];

        foreach ($this->storeManager->getWebsites() as $website) {
            $websiteId = (int) $website->getId();
            $storeIds  = $website->getStoreIds();

            $byWebsite[] = array_merge(
                [
                    'website_id'   => $websiteId,
                    'website_code' => $website->getCode(),
                    'website_name' => $website->getName(),
                    'currency'     => $this->getWebsiteCurrency($websiteId),
                ],
                $this->getWebsiteMetrics($storeIds)
            );
        }

        return [
            'total_orders'        => $this->getTotalOrders(),
            'orders_last_30_days' => $this->getOrdersLast30Days(),
            'orders_by_status'    => $this->getOrdersByStatus(),
            'by_website'          => $byWebsite,
        ];
    }

    private function getWebsiteCurrency(int $websiteId): string
    {
        return (string) $this->scopeConfig->getValue(
            'currency/options/base',
            ScopeInterface::SCOPE_WEBSITE,
            $websiteId
        );
    }

    private function getWebsiteMetrics(array $storeIds): array
    {
        return [
            'total_orders'         => $this->getTotalOrders($storeIds),
            'orders_last_30_days'  => $this->getOrdersLast30Days($storeIds),
            'orders_by_status'     => $this->getOrdersByStatus($storeIds),
            'total_revenue'        => $this->getTotalRevenue($storeIds),
            'revenue_last_30_days' => $this->getRevenueLast30Days($storeIds),
            'average_order_value'  => $this->getAverageOrderValue($storeIds),
        ];
    }

    private function getTotalOrders(array $storeIds = []): int
    {
        $collection = $this->collectionFactory->create();
        if ($storeIds) {
            $collection->addFieldToFilter('store_id', ['in' => $storeIds]);
        }
        return (int) $collection->getSize();
    }

    private function getOrdersLast30Days(array $storeIds = []): int
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('created_at', ['gteq' => date('Y-m-d', strtotime('-30 days'))]);
        if ($storeIds) {
            $collection->addFieldToFilter('store_id', ['in' => $storeIds]);
        }
        return (int) $collection->getSize();
    }

    private function getOrdersByStatus(array $storeIds = []): array
    {
        $collection = $this->collectionFactory->create();
        if ($storeIds) {
            $collection->addFieldToFilter('store_id', ['in' => $storeIds]);
        }
        $collection->setPageSize(0);
        $collection->getSelect()
            ->reset(\Zend_Db_Select::COLUMNS)
            ->columns(['status', 'count' => 'COUNT(*)'])
            ->group('status');

        $result = [];
        foreach ($collection->getConnection()->fetchAll($collection->getSelect()) as $row) {
            $result[$row['status']] = (int) $row['count'];
        }
        return $result;
    }

    private function getTotalRevenue(array $storeIds): float
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('store_id', ['in' => $storeIds]);
        $collection->setPageSize(0);
        $collection->getSelect()
            ->reset(\Zend_Db_Select::COLUMNS)
            ->columns(['total' => 'SUM(base_grand_total)']);
        $result = $collection->getConnection()->fetchOne($collection->getSelect());
        return round((float) $result, 2);
    }

    private function getRevenueLast30Days(array $storeIds): float
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('store_id', ['in' => $storeIds]);
        $collection->addFieldToFilter('created_at', ['gteq' => date('Y-m-d', strtotime('-30 days'))]);
        $collection->setPageSize(0);
        $collection->getSelect()
            ->reset(\Zend_Db_Select::COLUMNS)
            ->columns(['total' => 'SUM(base_grand_total)']);
        $result = $collection->getConnection()->fetchOne($collection->getSelect());
        return round((float) $result, 2);
    }

    private function getAverageOrderValue(array $storeIds): float
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('store_id', ['in' => $storeIds]);
        $collection->setPageSize(0);
        $collection->getSelect()
            ->reset(\Zend_Db_Select::COLUMNS)
            ->columns(['avg' => 'AVG(base_grand_total)']);
        $result = $collection->getConnection()->fetchOne($collection->getSelect());
        return round((float) $result, 2);
    }
}
