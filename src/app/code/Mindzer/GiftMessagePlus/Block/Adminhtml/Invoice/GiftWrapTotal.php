<?php

declare(strict_types=1);

namespace Mindzer\GiftMessagePlus\Block\Adminhtml\Invoice;

use Magento\Framework\View\Element\Template;
use Magento\Framework\DataObject;

class GiftWrapTotal extends Template
{
    public function initTotals()
    {
        $parent = $this->getParentBlock();
        $invoice = $parent->getSource();

        $amount = 0.0;
        $baseAmount = 0.0;

        foreach ($invoice->getAllItems() as $item) {
            $orderItem = $item->getOrderItem();

            if ($orderItem->getParentItemId()) {
                continue;
            }

            $options = $orderItem->getProductOptions() ?? [];

            $fee = $options['mindzer_giftwrap_fee'] ?? null;

            if (!$fee) {
                continue;
            }

            $qty = (float) $item->getQty();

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