<?php

declare(strict_types=1);

namespace Mindzer\GiftMessagePlus\Model\Total\Invoice;

use Magento\Sales\Model\Order\Invoice;
use Magento\Sales\Model\Order\Invoice\Total\AbstractTotal;

class GiftWrapFee extends AbstractTotal
{
    /**
     * Include the original gift wrapping fee in invoice totals.
     */
    public function collect(Invoice $invoice)
    {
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

        $invoice->setGrandTotal(
            (float) $invoice->getGrandTotal() + $amount
        );

        $invoice->setBaseGrandTotal(
            (float) $invoice->getBaseGrandTotal() + $baseAmount
        );

        return $this;
    }
}