<?php

namespace Klaviyo\Reclaim\Test\Unit\Plugin;

use Klaviyo\Reclaim\Block\Initialize;
use Klaviyo\Reclaim\Helper\ScopeSetting;
use Klaviyo\Reclaim\Plugin\CheckoutLayoutPlugin;
use Magento\Checkout\Block\Checkout\LayoutProcessor;
use Magento\Customer\Model\CustomerFactory;
use Magento\Customer\Model\Session;
use PHPUnit\Framework\TestCase;

class CheckoutScriptsTest extends TestCase
{
    public function testDisabledCheckoutOmitsEmailComponent(): void
    {
        $this->assertCheckoutComponent(false);
    }

    public function testEnabledCheckoutPreservesEmailComponent(): void
    {
        $this->assertCheckoutComponent(true);
    }

    private function assertCheckoutComponent(bool $enabled): void
    {
        $scope = $this->createMock(ScopeSetting::class);
        $scope->method('isEnabled')->willReturn($enabled ? '1' : '0');
        $scope->method('getMobileConsentIsActive')->willReturn('1');
        $scope->method('getConsentAtCheckoutEmailIsActive')->willReturn('1');
        $session = $this->createMock(Session::class);
        $session->method('isLoggedIn')->willReturn(false);
        $plugin = new CheckoutLayoutPlugin($scope, $session, $this->createMock(CustomerFactory::class));
        $xml = simplexml_load_file(dirname(__DIR__, 3) . '/view/frontend/layout/checkout_index_index.xml');
        $steps = $xml->xpath('//item[@name="steps"]/item[@name="children"]/item[@name="klaviyo-checkout-step"]');
        $component = ['component' => (string) $steps[0]->item];
        $layout = ['components' => ['checkout' => ['children' => ['steps' => ['children' => [
            'klaviyo-checkout-step' => $component,
            'unrelated-step' => ['component' => 'example/component'],
        ]]]]]];
        $result = $plugin->afterProcess($this->createMock(LayoutProcessor::class), $layout);
        $children = $result['components']['checkout']['children']['steps']['children'];
        $this->assertSame($enabled, isset($children['klaviyo-checkout-step']));
        $this->assertSame(['component' => 'example/component'], $children['unrelated-step']);
        if ($enabled) {
            $this->assertSame($component, $children['klaviyo-checkout-step']);
            $this->assertArrayHasKey('kl_sms_consent', $children['shipping-step']['children']
                ['shippingAddress']['children']['shipping-address-fieldset']['children']);
        } else {
            $this->assertSame(['unrelated-step' => ['component' => 'example/component']], $children);
        }
    }

    public function testDisabledPageDoesNotRegisterShippingMixin(): void
    {
        $this->assertShippingMixin(false);
    }

    public function testEnabledPageRegistersShippingMixin(): void
    {
        $this->assertShippingMixin(true);
    }

    public function testEnabledPagePreservesDownstreamMixinDisable(): void
    {
        $this->assertShippingMixin(true, true);
    }

    private function assertShippingMixin(bool $enabled, bool $downstreamDisabled = false): void
    {
        $root = dirname(__DIR__, 3);
        $config = file_get_contents($root . '/view/frontend/requirejs-config.js');
        if ($downstreamDisabled) {
            $config .= "'Klaviyo_Reclaim/js/mixin/shipping-payload-extender-mixin': false";
        }
        $rendered = '';
        $xml = simplexml_load_file($root . '/view/frontend/layout/default.xml');
        $blocks = $xml->xpath('//referenceBlock[@name="head.additional"]/block');
        foreach ($blocks as $definition) {
            $template = (string) $definition['template'];
            if (strpos($template, 'Klaviyo_Reclaim::') !== 0) {
                continue;
            }
            $block = $this->createMock(Initialize::class);
            $block->method('isKlaviyoEnabled')->willReturn($enabled);
            $secureRenderer = new class {
                public function renderTag($tag, $attributes, $content, $textContent): string
                {
                    return '<script>' . $content . '</script>';
                }
            };
            ob_start();
            include $root . '/view/frontend/templates/' . substr($template, strlen('Klaviyo_Reclaim::'));
            $rendered .= ob_get_clean();
        }
        preg_match_all(
            "/'Klaviyo_Reclaim\/js\/mixin\/shipping-payload-extender-mixin': (true|false)/",
            $config . $rendered,
            $registrations
        );
        $this->assertSame($enabled && !$downstreamDisabled, end($registrations[1]) === 'true');
        if ($enabled) {
            $this->assertSame('', trim($rendered));
            $this->assertStringContainsString(
                'Magento_Checkout/js/model/shipping-save-processor/payload-extender',
                $config
            );
        }
    }
}
