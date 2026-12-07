<?php

namespace Magento\Checkout\Model;

if (!class_exists(\Magento\Checkout\Model\Session::class, false)) {
    class Session
    {
        public function replaceQuote($quote)
        {
            return $this;
        }

        public function loadCustomerQuote()
        {
            return $this;
        }
    }
}
