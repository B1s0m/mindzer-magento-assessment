<?php

declare(strict_types=1);

namespace Mindzer\GiftMessagePlus\Block\Adminhtml\Order;

use Magento\Framework\View\Element\Template;
use Magento\Framework\DataObject;

class GiftWrapTotal extends Template
{
    /**
     * Display gift wrapping fees in order totals.
     */
    public function initTotals()
    {
        $parent = $this->getParentBlock();
        $order = $parent->getSource();

        $amount = 0.0;
        $baseAmount = 0.0;

        foreach ($order->getAllItems() as $item) {

            if ($item->getParentItemId()) {
                continue;
            }

            $options = $item->getProductOptions() ?? [];

            $fee = $options['mindzer_giftwrap_fee'] ?? null;

            if (!$fee) {
                continue;
            }

            $qty = (float) $item->getQtyOrdered();

            $amount += (float) $fee['amount'] * $qty;

            $baseAmount += (float) $fee['base_amount'] * $qty;
        }

        if ($amount > 0) {
            $parent->addTotalBefore(
                new DataObject([
                    'code' => 'mindzer_giftwrap',
                    'label' => __('Gift Wrapping'),
                    'value' => $amount,
                    'base_value' => $baseAmount
                ]),
                'grand_total'
            );
        }

        return $this;
    }
}