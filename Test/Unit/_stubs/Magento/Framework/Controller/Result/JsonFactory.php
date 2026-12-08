<?php

namespace Magento\Framework\Controller\Result;

require_once __DIR__ . '/Json.php';

if (!class_exists(\Magento\Framework\Controller\Result\JsonFactory::class, false)) {
    class JsonFactory
    {
        public function create()
        {
            return new Json();
        }
    }
}
