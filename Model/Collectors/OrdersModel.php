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

class OrdersModel implements CollectorInterface
{
    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly ScopeConfigInterface $scopeConfig,
    ) {
    }

    public function getData(): array
    {
        return [
            'total_orders'         => $this->getTotalOrders(),
            'orders_last_30_days'  => $this->getOrdersLast30Days(),
            'orders_by_status'     => $this->getOrdersByStatus(),
            'total_revenue'        => $this->getTotalRevenue(),
            'revenue_last_30_days' => $this->getRevenueLast30Days(),
            'average_order_value'  => $this->getAverageOrderValue(),
            'currency'             => $this->scopeConfig->getValue('currency/options/base'),
        ];
    }

    private function getTotalOrders(): int
    {
        return (int) $this->collectionFactory->create()->getSize();
    }

    private function getOrdersLast30Days(): int
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('created_at', ['gteq' => date('Y-m-d', strtotime('-30 days'))]);
        return (int) $collection->getSize();
    }

    private function getOrdersByStatus(): array
    {
        $collection = $this->collectionFactory->create();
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

    private function getTotalRevenue(): float
    {
        $collection = $this->collectionFactory->create();
        $collection->setPageSize(0);
        $collection->getSelect()
            ->reset(\Zend_Db_Select::COLUMNS)
            ->columns(['total' => 'SUM(base_grand_total)']);
        $result = $collection->getConnection()->fetchOne($collection->getSelect());
        return round((float) $result, 2);
    }

    private function getRevenueLast30Days(): float
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('created_at', ['gteq' => date('Y-m-d', strtotime('-30 days'))]);
        $collection->setPageSize(0);
        $collection->getSelect()
            ->reset(\Zend_Db_Select::COLUMNS)
            ->columns(['total' => 'SUM(base_grand_total)']);
        $result = $collection->getConnection()->fetchOne($collection->getSelect());
        return round((float) $result, 2);
    }

    private function getAverageOrderValue(): float
    {
        $collection = $this->collectionFactory->create();
        $collection->setPageSize(0);
        $collection->getSelect()
            ->reset(\Zend_Db_Select::COLUMNS)
            ->columns(['avg' => 'AVG(base_grand_total)']);
        $result = $collection->getConnection()->fetchOne($collection->getSelect());
        return round((float) $result, 2);
    }
}
