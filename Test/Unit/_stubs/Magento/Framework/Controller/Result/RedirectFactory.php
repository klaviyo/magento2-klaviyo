<?php

namespace Magento\Framework\Controller\Result;

require_once __DIR__ . '/Redirect.php';

if (!class_exists(\Magento\Framework\Controller\Result\RedirectFactory::class, false)) {
    class RedirectFactory
    {
        public function create()
        {
            return new Redirect();
        }
    }
}
