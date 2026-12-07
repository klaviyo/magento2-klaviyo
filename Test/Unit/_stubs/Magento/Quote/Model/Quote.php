<?php

namespace Magento\Quote\Model;

if (!class_exists(\Magento\Quote\Model\Quote::class, false)) {
    class Quote
    {
        /** @var int|string|null */
        private $customerId;

        public function __construct($customerId = null)
        {
            $this->customerId = $customerId;
        }

        public function getCustomerId()
        {
            return $this->customerId;
        }
    }
}
