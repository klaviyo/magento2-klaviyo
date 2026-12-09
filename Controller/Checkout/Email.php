<?php

namespace Klaviyo\Reclaim\Controller\Checkout;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\JsonFactory;

class Email extends Action implements HttpPostActionInterface
{
    /**
     * @var JsonFactory
     */
    protected $resultJsonFactory;

    /**
     * @var \Magento\Framework\ObjectManagerInterface
     */
    protected $_objectManager;

    public function __construct(
        Context $context,
        JsonFactory $resultJsonFactory
    ) {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
        $this->_objectManager = $context->getObjectManager();
    }

    /**
     * Endpoint /reclaim/checkout/email resolves here. A quote's email address
     * is AJAX'd here after the email input changes. We look up the current
     * quote and save the email on it, since Magento doesn't do that on its own.
     *
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $result = $this->resultJsonFactory->create();
        $quote = $this->_objectManager->create('Magento\Checkout\Model\Cart')->getQuote();

        $customer_email = $this->getRequest()->getParam('email');
        if (!filter_var($customer_email, FILTER_VALIDATE_EMAIL)) {
            return $result->setHttpResponseCode(400)->setData(['success' => false]);
        }

        $quote->setCustomerEmail($customer_email);
        $quote->save();

        return $result->setData(['success' => true]);
    }
}
