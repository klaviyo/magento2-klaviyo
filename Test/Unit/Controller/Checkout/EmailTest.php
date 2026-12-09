<?php

namespace Klaviyo\Reclaim\Test\Unit\Controller\Checkout;

use Klaviyo\Reclaim\Controller\Checkout\Email;
use Magento\Checkout\Model\Cart;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\ObjectManagerInterface;
use Magento\Quote\Model\Quote;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class EmailTest extends TestCase
{
    /** @var RequestInterface&MockObject */
    private $request;

    /** @var ObjectManagerInterface&MockObject */
    private $objectManager;

    /** @var Quote&MockObject */
    private $quote;

    protected function setUp(): void
    {
        $this->request = $this->createMock(RequestInterface::class);
        $this->objectManager = $this->createMock(ObjectManagerInterface::class);
        $this->quote = $this->getMockBuilder(Quote::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['setCustomerEmail', 'save', 'getData'])
            ->getMock();
    }

    private function makeController(): Email
    {
        $jsonFactory = $this->getMockBuilder(JsonFactory::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['create'])
            ->getMock();
        $jsonFactory->method('create')->willReturnCallback(function () {
            return new Json();
        });

        $context = $this->getMockBuilder(Context::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getRequest', 'getObjectManager'])
            ->getMock();
        $context->method('getRequest')->willReturn($this->request);
        $context->method('getObjectManager')->willReturn($this->objectManager);

        $cart = $this->getMockBuilder(Cart::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getQuote'])
            ->getMock();
        $cart->method('getQuote')->willReturn($this->quote);
        $this->objectManager->method('create')
            ->with('Magento\Checkout\Model\Cart')
            ->willReturn($cart);

        return new Email($context, $jsonFactory);
    }

    public function test_invalid_email_returns_400_without_saving_quote(): void
    {
        $this->request->method('getParam')->with('email')->willReturn('not-an-email');
        $this->quote->expects($this->never())->method('setCustomerEmail');
        $this->quote->expects($this->never())->method('save');

        $result = $this->makeController()->execute();

        $this->assertSame(400, $result->httpResponseCode);
        $this->assertSame(['success' => false], $result->data);
    }

    public function test_valid_email_saves_quote_and_returns_success_flag_only(): void
    {
        $this->request->method('getParam')->with('email')->willReturn('shopper@example.com');
        $this->quote->expects($this->once())
            ->method('setCustomerEmail')
            ->with('shopper@example.com')
            ->willReturnSelf();
        $this->quote->expects($this->once())->method('save');
        $this->quote->expects($this->never())->method('getData');

        $result = $this->makeController()->execute();

        $this->assertNull($result->httpResponseCode);
        $this->assertSame(['success' => true], $result->data);
        $this->assertArrayNotHasKey('customer_email', $result->data);
    }

    public function test_controller_is_post_only(): void
    {
        $this->assertInstanceOf(
            \Magento\Framework\App\Action\HttpPostActionInterface::class,
            $this->makeController()
        );
    }
}
