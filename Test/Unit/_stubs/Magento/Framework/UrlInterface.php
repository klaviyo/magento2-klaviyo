<?php

namespace Magento\Framework;

if (!interface_exists(\Magento\Framework\UrlInterface::class, false)) {
    interface UrlInterface
    {
        public function getCurrentUrl();
    }
}
