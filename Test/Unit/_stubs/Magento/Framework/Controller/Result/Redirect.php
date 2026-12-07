<?php

namespace Magento\Framework\Controller\Result;

if (!class_exists(\Magento\Framework\Controller\Result\Redirect::class, false)) {
    class Redirect
    {
        /** @var string|null */
        public $path;

        /** @var array */
        public $arguments = [];

        public function setPath($path, $arguments = [])
        {
            $this->path = $path;
            $this->arguments = $arguments;
            return $this;
        }
    }
}
