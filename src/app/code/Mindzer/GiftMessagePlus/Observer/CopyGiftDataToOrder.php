<?php

declare(strict_types=1);

namespace Mindzer\GiftMessagePlus\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Quote\Model\Quote;
use Magento\Sales\Model\Order;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Mindzer\GiftMessagePlus\Model\Config;

class CopyGiftDataToOrder implements ObserverInterface
{
    public function __construct(
        private Config $config,
        private PriceCurrencyInterface $priceCurrency
    ) {}

    public function execute(Observer $observer): void
    {
        $order = $observer->getEvent()->getData('order');
        $quote = $observer->getEvent()->getData('quote');

        if (!$order instanceof Order || !$quote instanceof Quote) {
            return;
        }

        $storeId = (int) $quote->getStoreId();

        foreach ($order->getAllItems() as $orderItem) {

            $quoteItem = $quote->getItemById(
                $orderItem->getQuoteItemId()
            );

            if (!$quoteItem) {
                continue;
            }

            // Copy gift information to the order item.
            $orderItem->setData(
                'mindzer_gift_message',
                $quoteItem->getData('mindzer_gift_message')
            );

            $orderItem->setData(
                'mindzer_gift_wrap',
                (int) $quoteItem->getData('mindzer_gift_wrap')
            );

            // Save the original gift wrapping fee.
            if (
                !$quoteItem->getParentItem() &&
                $this->config->isEnabled($storeId) &&
                (int) $quoteItem->getData('mindzer_gift_wrap') === 1
            ) {
                $baseFee = $this->config->getWrapFee($storeId);

                $options = $orderItem->getProductOptions() ?? [];

                $options['mindzer_giftwrap_fee'] = [
                    'base_amount' => $baseFee,
                    'amount' => $this->priceCurrency->convert(
                        $baseFee,
                        $quote->getStore()
                    )
                ];

                $orderItem->setProductOptions($options);
            }
        }
    }
}