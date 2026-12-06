<?php
declare(strict_types=1);

namespace Mindzer\GiftMessagePlus\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
/**
 * Reads the Gift Message Plus settings from Stores > Configuration > Mindzer.
 */
class Config
{
    public const XML_PATH_ENABLED = 'mindzer_giftmessage/general/enabled';
    public const XML_PATH_WRAP_FEE = 'mindzer_giftmessage/general/wrap_fee';
    public const MAX_MESSAGE_LENGTH = 200;

    public $scopeConfig;

    public function __construct(
        ScopeConfigInterface $scopeConfig
    ) {
        $this->scopeConfig = $scopeConfig;
    }
// Read configuration using the store scope to respect
// individual store settings instead of global defaults.
    public function isEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
              self::XML_PATH_ENABLED,  
              ScopeInterface::SCOPE_STORE,
              $storeId
              );
    }
// Read configuration using the store scope to respect
// individual store settings instead of global defaults.
   public function getWrapFee(?int $storeId = null): float
{
    return (float) $this->scopeConfig->getValue(
        self::XML_PATH_WRAP_FEE,
        ScopeInterface::SCOPE_STORE,
        $storeId
    );
}
}
