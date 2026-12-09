<?php

namespace Magento\Framework\Controller\Result;

if (!class_exists(\Magento\Framework\Controller\Result\Json::class, false)) {
    class Json
    {
        /** @var int|null */
        public $httpResponseCode;

        /** @var array */
        public $data = [];

        public function setHttpResponseCode($code)
        {
            $this->httpResponseCode = $code;
            return $this;
        }

        public function setData($data)
        {
            $this->data = $data;
            return $this;
        }
    }
}
