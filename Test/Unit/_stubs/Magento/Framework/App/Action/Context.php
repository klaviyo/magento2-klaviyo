<?php

namespace Magento\Framework\App\Action;

if (!class_exists(\Magento\Framework\App\Action\Context::class, false)) {
    class Context
    {
        public function getRequest()
        {
            return null;
        }

        public function getResponse()
        {
            return null;
        }

        public function getObjectManager()
        {
            return null;
        }

        public function getEventManager()
        {
            return null;
        }

        public function getUrl()
        {
            return null;
        }

        public function getActionFlag()
        {
            return null;
        }

        public function getRedirect()
        {
            return null;
        }

        public function getView()
        {
            return null;
        }

        public function getMessageManager()
        {
            return null;
        }

        public function getResultRedirectFactory()
        {
            return null;
        }

        public function getResultFactory()
        {
            return null;
        }
    }
}
