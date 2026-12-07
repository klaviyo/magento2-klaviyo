<?php

namespace Magento\Quote\Model;

if (!class_exists(\Magento\Quote\Model\QuoteIdMask::class, false)) {
    class QuoteIdMask
    {
        public function load($value, $field = null)
        {
            return $this;
        }

        public function getQuoteId()
        {
            return null;
        }
    }
}
