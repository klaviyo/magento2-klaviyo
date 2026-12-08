<?php

namespace Magento\Framework\App\Action;

require_once __DIR__ . '/Context.php';

if (!class_exists(\Magento\Framework\App\Action\Action::class, false)) {
    class Action
    {
        /**
         * @var \Magento\Framework\Controller\Result\RedirectFactory
         */
        protected $resultRedirectFactory;

        /**
         * @var \Magento\Framework\Message\ManagerInterface
         */
        protected $messageManager;

        /**
         * @var \Magento\Framework\UrlInterface
         */
        protected $_url;

        /**
         * @var \Magento\Framework\App\RequestInterface
         */
        protected $_request;

        public function __construct(Context $context)
        {
            $this->resultRedirectFactory = $context->getResultRedirectFactory();
            $this->messageManager = $context->getMessageManager();
            $this->_url = $context->getUrl();
            $this->_request = $context->getRequest();
        }

        public function getRequest()
        {
            return $this->_request;
        }
    }
}
