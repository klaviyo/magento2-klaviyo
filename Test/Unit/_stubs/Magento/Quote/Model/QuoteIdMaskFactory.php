<?php

namespace Magento\Quote\Model;

require_once __DIR__ . '/QuoteIdMask.php';

if (!class_exists(\Magento\Quote\Model\QuoteIdMaskFactory::class, false)) {
    class QuoteIdMaskFactory
    {
        public function create()
        {
            return new QuoteIdMask();
        }
    }
}
