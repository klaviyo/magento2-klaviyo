<?php

namespace Magento\Framework\App\Action;

if (!interface_exists(\Magento\Framework\App\Action\HttpPostActionInterface::class, false)) {
    interface HttpPostActionInterface
    {
        public function execute();
    }
}
