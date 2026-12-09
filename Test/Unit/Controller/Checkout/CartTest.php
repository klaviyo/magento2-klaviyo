<?php

namespace Klaviyo\Reclaim\Test\Unit\Controller\Checkout;

use Klaviyo\Reclaim\Controller\Checkout\Cart;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Phrase;
use Magento\Framework\UrlInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\QuoteIdMask;
use Magento\Quote\Model\QuoteIdMaskFactory;
use Magento\Quote\Model\QuoteRepository;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CartTest extends TestCase
{
    /** @var RequestInterface&MockObject */
    private $request;

    /** @var CustomerSession&MockObject */
    private $customerSession;

    /** @var CheckoutSession&MockObject */
    private $checkoutSession;

    /** @var QuoteRepository&MockObject */
    private $quoteRepository;

    /** @var QuoteIdMaskFactory&MockObject */
    private $quoteIdMaskFactory;

    /** @var ManagerInterface&MockObject */
    private $messageManager;

    /** @var UrlInterface&MockObject */
    private $url;

    /** @var RedirectFactory&MockObject */
    private $redirectFactory;

    protected function setUp(): void
    {
        $this->request = $this->createMock(RequestInterface::class);
        $this->customerSession = $this->getMockBuilder(CustomerSession::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['isLoggedIn', 'getCustomerId', 'setBeforeAuthUrl'])
            ->getMock();
        $this->checkoutSession = $this->getMockBuilder(CheckoutSession::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['replaceQuote', 'loadCustomerQuote'])
            ->getMock();
        $this->quoteRepository = $this->getMockBuilder(QuoteRepository::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getActive', 'getActiveForCustomer', 'get'])
            ->getMock();
        $this->quoteIdMaskFactory = $this->getMockBuilder(QuoteIdMaskFactory::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['create'])
            ->getMock();
        $this->messageManager = $this->createMock(ManagerInterface::class);
        $this->url = $this->createMock(UrlInterface::class);
        $this->redirectFactory = $this->getMockBuilder(RedirectFactory::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['create'])
            ->getMock();
    }

    private function makeController(): Cart
    {
        $context = $this->getMockBuilder(Context::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getRequest', 'getResultRedirectFactory', 'getMessageManager', 'getUrl'])
            ->getMock();
        $context->method('getRequest')->willReturn($this->request);
        $context->method('getResultRedirectFactory')->willReturn($this->redirectFactory);
        $context->method('getMessageManager')->willReturn($this->messageManager);
        $context->method('getUrl')->willReturn($this->url);

        $this->redirectFactory->method('create')->willReturnCallback(function () {
            return new Redirect();
        });

        return new Cart(
            $context,
            $this->quoteRepository,
            $this->quoteIdMaskFactory,
            $this->customerSession,
            $this->checkoutSession
        );
    }

    private function withParams(array $params): void
    {
        $this->request->method('getParams')->willReturn($params);
    }

    public function test_guest_masked_guest_quote_loads_without_merge(): void
    {
        $quote = new Quote(null);
        $mask = $this->getMockBuilder(QuoteIdMask::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['load', 'getQuoteId'])
            ->getMock();
        $mask->method('load')->with('guest-mask', 'masked_id')->willReturnSelf();
        $mask->method('getQuoteId')->willReturn(10);
        $this->quoteIdMaskFactory->method('create')->willReturn($mask);

        $this->withParams(['quote_id' => 'guest-mask', 'utm_source' => 'email']);
        $this->customerSession->method('isLoggedIn')->willReturn(false);
        $this->quoteRepository->expects($this->once())->method('getActive')->with(10)->willReturn($quote);
        $this->checkoutSession->expects($this->once())->method('replaceQuote')->with($quote);
        $this->checkoutSession->expects($this->never())->method('loadCustomerQuote');
        $this->quoteRepository->expects($this->never())->method('getActiveForCustomer');

        $result = $this->makeController()->execute();

        $this->assertInstanceOf(Redirect::class, $result);
        $this->assertSame('checkout/cart', $result->path);
        $this->assertSame(['utm_source' => 'email'], $result->arguments['_query']);
    }

    public function test_logged_in_masked_guest_quote_merges_via_loadCustomerQuote(): void
    {
        $quote = new Quote(null);
        $mask = $this->getMockBuilder(QuoteIdMask::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['load', 'getQuoteId'])
            ->getMock();
        $mask->method('load')->willReturnSelf();
        $mask->method('getQuoteId')->willReturn(11);
        $this->quoteIdMaskFactory->method('create')->willReturn($mask);

        $this->withParams(['quote_id' => 'guest-mask']);
        $this->customerSession->method('isLoggedIn')->willReturn(true);
        $this->customerSession->method('getCustomerId')->willReturn(42);
        $this->quoteRepository->method('getActive')->willReturn($quote);
        $this->checkoutSession->expects($this->once())->method('replaceQuote')->with($quote);
        $this->checkoutSession->expects($this->once())->method('loadCustomerQuote');

        $result = $this->makeController()->execute();

        $this->assertSame('checkout/cart', $result->path);
    }

    public function test_guest_kx_identifier_redirects_to_login_with_before_auth_url(): void
    {
        $this->withParams(['quote_id' => 'kx_identifier_MTIz']);
        $this->customerSession->method('isLoggedIn')->willReturn(false);
        $this->url->method('getCurrentUrl')->willReturn('https://shop.example/reclaim/checkout/cart?quote_id=kx_identifier_MTIz');
        $this->customerSession->expects($this->once())
            ->method('setBeforeAuthUrl')
            ->with('https://shop.example/reclaim/checkout/cart?quote_id=kx_identifier_MTIz');
        $this->checkoutSession->expects($this->never())->method('loadCustomerQuote');
        $this->quoteRepository->expects($this->never())->method('getActiveForCustomer');

        $result = $this->makeController()->execute();

        $this->assertSame('customer/account/login', $result->path);
    }

    public function test_logged_in_kx_identifier_loads_own_quote_and_ignores_token_customer_id(): void
    {
        $this->withParams(['quote_id' => 'kx_identifier_' . base64_encode('999')]);
        $this->customerSession->method('isLoggedIn')->willReturn(true);
        $this->customerSession->method('getCustomerId')->willReturn(42);
        $this->checkoutSession->expects($this->once())->method('loadCustomerQuote');
        $this->quoteRepository->expects($this->never())->method('getActiveForCustomer');
        $this->checkoutSession->expects($this->never())->method('replaceQuote');

        $result = $this->makeController()->execute();

        $this->assertSame('checkout/cart', $result->path);
    }

    public function test_guest_masked_registered_quote_redirects_to_login(): void
    {
        $quote = new Quote(7);
        $mask = $this->getMockBuilder(QuoteIdMask::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['load', 'getQuoteId'])
            ->getMock();
        $mask->method('load')->willReturnSelf();
        $mask->method('getQuoteId')->willReturn(12);
        $this->quoteIdMaskFactory->method('create')->willReturn($mask);

        $this->withParams(['quote_id' => 'customer-mask']);
        $this->customerSession->method('isLoggedIn')->willReturn(false);
        $this->quoteRepository->method('getActive')->willReturn($quote);
        $this->url->method('getCurrentUrl')->willReturn('https://shop.example/reclaim');
        $this->customerSession->expects($this->once())->method('setBeforeAuthUrl');
        $this->checkoutSession->expects($this->never())->method('replaceQuote');

        $result = $this->makeController()->execute();

        $this->assertSame('customer/account/login', $result->path);
    }

    public function test_logged_in_masked_own_registered_quote_loads_and_merges(): void
    {
        $quote = new Quote(42);
        $mask = $this->getMockBuilder(QuoteIdMask::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['load', 'getQuoteId'])
            ->getMock();
        $mask->method('load')->willReturnSelf();
        $mask->method('getQuoteId')->willReturn(13);
        $this->quoteIdMaskFactory->method('create')->willReturn($mask);

        $this->withParams(['quote_id' => 'own-mask']);
        $this->customerSession->method('isLoggedIn')->willReturn(true);
        $this->customerSession->method('getCustomerId')->willReturn(42);
        $this->quoteRepository->method('getActive')->willReturn($quote);
        $this->checkoutSession->expects($this->once())->method('replaceQuote')->with($quote);
        $this->checkoutSession->expects($this->once())->method('loadCustomerQuote');

        $result = $this->makeController()->execute();

        $this->assertSame('checkout/cart', $result->path);
    }

    public function test_logged_in_masked_other_customer_quote_is_ignored(): void
    {
        $quote = new Quote(99);
        $mask = $this->getMockBuilder(QuoteIdMask::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['load', 'getQuoteId'])
            ->getMock();
        $mask->method('load')->willReturnSelf();
        $mask->method('getQuoteId')->willReturn(14);
        $this->quoteIdMaskFactory->method('create')->willReturn($mask);

        $this->withParams(['quote_id' => 'other-mask']);
        $this->customerSession->method('isLoggedIn')->willReturn(true);
        $this->customerSession->method('getCustomerId')->willReturn(42);
        $this->quoteRepository->method('getActive')->willReturn($quote);
        $this->checkoutSession->expects($this->never())->method('replaceQuote');
        $this->checkoutSession->expects($this->never())->method('loadCustomerQuote');

        $result = $this->makeController()->execute();

        $this->assertSame('checkout/cart', $result->path);
    }

    public function test_inactive_or_missing_masked_quote_is_noop(): void
    {
        $mask = $this->getMockBuilder(QuoteIdMask::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['load', 'getQuoteId'])
            ->getMock();
        $mask->method('load')->willReturnSelf();
        $mask->method('getQuoteId')->willReturn(15);
        $this->quoteIdMaskFactory->method('create')->willReturn($mask);

        $this->withParams(['quote_id' => 'gone-mask']);
        $this->customerSession->method('isLoggedIn')->willReturn(false);
        $this->quoteRepository->method('getActive')
            ->willThrowException(new NoSuchEntityException(new Phrase('No such entity')));
        $this->checkoutSession->expects($this->never())->method('replaceQuote');

        $result = $this->makeController()->execute();

        $this->assertSame('checkout/cart', $result->path);
    }

    public function test_merge_localized_exception_adds_message_and_still_redirects_to_cart(): void
    {
        $quote = new Quote(null);
        $mask = $this->getMockBuilder(QuoteIdMask::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['load', 'getQuoteId'])
            ->getMock();
        $mask->method('load')->willReturnSelf();
        $mask->method('getQuoteId')->willReturn(16);
        $this->quoteIdMaskFactory->method('create')->willReturn($mask);

        $this->withParams(['quote_id' => 'guest-mask']);
        $this->customerSession->method('isLoggedIn')->willReturn(true);
        $this->customerSession->method('getCustomerId')->willReturn(42);
        $this->quoteRepository->method('getActive')->willReturn($quote);
        $this->checkoutSession->method('replaceQuote')->willReturnSelf();
        $this->checkoutSession->method('loadCustomerQuote')
            ->willThrowException(new LocalizedException(new Phrase('Not enough stock')));
        $this->messageManager->expects($this->once())
            ->method('addErrorMessage')
            ->with('Not enough stock');

        $result = $this->makeController()->execute();

        $this->assertSame('checkout/cart', $result->path);
    }
}
