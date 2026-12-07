<?php

namespace Klaviyo\Reclaim\Controller\Checkout;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Model\QuoteIdMaskFactory;
use Magento\Quote\Model\QuoteRepository;

class Cart extends Action
{
    /**
     * @var QuoteRepository
     */
    protected $quoteRepository;

    /**
     * @var \Magento\Framework\App\RequestInterface
     */
    protected $request;

    /**
     * @var QuoteIdMaskFactory
     */
    private $quoteIdMaskFactory;

    /**
     * @var CustomerSession
     */
    private $customerSession;

    /**
     * @var CheckoutSession
     */
    private $checkoutSession;

    public function __construct(
        Context $context,
        QuoteRepository $quoteRepository,
        QuoteIdMaskFactory $quoteIdMaskFactory,
        CustomerSession $customerSession,
        CheckoutSession $checkoutSession
    ) {
        $this->quoteRepository = $quoteRepository;
        $this->request = $context->getRequest();
        $this->quoteIdMaskFactory = $quoteIdMaskFactory;
        $this->customerSession = $customerSession;
        $this->checkoutSession = $checkoutSession;

        parent::__construct($context);
    }

    /**
     * Endpoint /reclaim/checkout/cart resolves here. Loads an existing quote into
     * the current session via Magento's customer-quote merge rules, then redirects
     * to checkout/cart. Missing or unauthorized quotes leave the session unchanged.
     *
     * @return Redirect
     */
    public function execute()
    {
        $params = $this->request->getParams();
        $quoteId = isset($params['quote_id']) ? $params['quote_id'] : '';
        unset($params['quote_id']);

        if ($quoteId !== '') {
            if (strpos($quoteId, 'kx_identifier_') !== false) {
                $redirect = $this->restoreLoggedInCustomerQuote();
                if ($redirect !== null) {
                    return $redirect;
                }
            } else {
                $redirect = $this->restoreMaskedQuote($quoteId);
                if ($redirect !== null) {
                    return $redirect;
                }
            }
        }

        return $this->redirectToCart($params);
    }

    /**
     * kx_identifier_ tokens are not credentials. Restore only the logged-in
     * customer's own active quote via Magento's merge path.
     *
     * @return Redirect|null Login redirect, or null to continue to cart
     */
    private function restoreLoggedInCustomerQuote(): ?Redirect
    {
        if (!$this->customerSession->isLoggedIn()) {
            return $this->redirectToLogin();
        }

        $this->loadCustomerQuoteSafely();
        return null;
    }

    /**
     * Restore a quote by masked id, with ownership checks for registered carts.
     *
     * @param string $maskedId
     * @return Redirect|null Login redirect, or null to continue to cart
     */
    private function restoreMaskedQuote(string $maskedId): ?Redirect
    {
        try {
            $quoteIdMask = $this->quoteIdMaskFactory->create()->load($maskedId, 'masked_id');
            $quote = $this->quoteRepository->getActive($quoteIdMask->getQuoteId());
        } catch (NoSuchEntityException $ex) {
            return null;
        }

        $ownerId = $quote->getCustomerId() ? (int) $quote->getCustomerId() : null;
        $currentId = $this->customerSession->isLoggedIn()
            ? (int) $this->customerSession->getCustomerId()
            : null;

        if ($ownerId && !$currentId) {
            return $this->redirectToLogin();
        }

        if ($ownerId && $currentId && $ownerId !== $currentId) {
            return null;
        }

        $this->checkoutSession->replaceQuote($quote);
        if ($currentId) {
            $this->loadCustomerQuoteSafely();
        }

        return null;
    }

    private function loadCustomerQuoteSafely(): void
    {
        try {
            $this->checkoutSession->loadCustomerQuote();
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }
    }

    private function redirectToLogin(): Redirect
    {
        $this->customerSession->setBeforeAuthUrl($this->_url->getCurrentUrl());
        return $this->resultRedirectFactory->create()->setPath('customer/account/login');
    }

    /**
     * @param array $params
     * @return Redirect
     */
    private function redirectToCart(array $params): Redirect
    {
        $redirect = $this->resultRedirectFactory->create();
        $redirect->setPath('checkout/cart', ['_query' => $params]);
        return $redirect;
    }
}
