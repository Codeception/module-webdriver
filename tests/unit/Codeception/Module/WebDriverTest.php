<?php

use Codeception\Stub;
use Codeception\Stub\Expected;
use Codeception\Test\Metadata;
use Codeception\Util\Maybe;
use Facebook\WebDriver\WebDriverBy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Assert;

class WebDriverTest extends \Codeception\Test\Unit
{
    public const MODULE_CLASS = 'Codeception\Module\WebDriver';
    public const WEBDRIVER_CLASS = 'Facebook\WebDriver\Remote\RemoteWebDriver';

    public function testCreateTestScreenshotOnFail()
    {
        $test = Stub::make(
            \Codeception\Test\TestCaseWrapper::class,
            [
                'getSignature' => 'testLogin',
                'getMetadata' => new Metadata(),
                'getScenario' => null,
            ]
        );
        $fakeWd = Stub::make(self::WEBDRIVER_CLASS, [
            'takeScreenshot' => Expected::once(function ($filename) use ($test) {
                Assert::assertSame(
                    codecept_log_dir(get_class($test) . '.testLogin.fail.png'),
                    $filename
                );
            }),
            'getPageSource' => Expected::once(function () {
            }),
            'manage' => Stub::make('\Facebook\WebDriver\WebDriverOptions', [
                'getAvailableLogTypes' => Expected::atLeastOnce(fn() => []),
            ]),
        ]);
        $module = Stub::make(self::MODULE_CLASS, ['webDriver' => $fakeWd]);
        $module->_failed($test, new \PHPUnit\Framework\AssertionFailedError());
    }

    public function testCreateCestScreenshotOnFail()
    {
        $fakeWd = Stub::make(self::WEBDRIVER_CLASS, [
            'takeScreenshot' => Expected::once(function ($filename) {
                Assert::assertSame(codecept_log_dir('stdClass.login.fail.png'), $filename);
            }),
            'getPageSource' => Expected::once(function () {
            }),
            'manage' => Stub::make('\Facebook\WebDriver\WebDriverOptions', [
                'getAvailableLogTypes' => Expected::atLeastOnce(fn() => []),
            ]),
        ]);
        $module = Stub::make(self::MODULE_CLASS, ['webDriver' => $fakeWd]);
        $cest = new \Codeception\Test\Cest(
            new class {
                public function login()
                {
                }
            },
            'login',
            'someCest.php',
        );
        $module->_failed($cest, new \PHPUnit\Framework\AssertionFailedError());
    }

    #[DataProvider('timeoutConfigProvider')]
    public function testConnectionAndRequestTimeouts(array $config, ?int $expectedConnectionTimeout, ?int $expectedRequestTimeout)
    {
        $module = new \Codeception\Module\WebDriver(
            Stub::make(\Codeception\Lib\ModuleContainer::class),
            array_merge(['url' => 'http://localhost', 'browser' => 'chrome'], $config)
        );
        $module->_initialize();

        $this->assertSame($expectedConnectionTimeout, $this->getProtectedProperty($module, 'connectionTimeoutInMs'));
        $this->assertSame($expectedRequestTimeout, $this->getProtectedProperty($module, 'requestTimeoutInMs'));
    }

    public static function timeoutConfigProvider(): array
    {
        return [
            'defaults are left to php-webdriver' => [[], null, null],
            'custom values' => [['connection_timeout' => 5, 'request_timeout' => 60], 5000, 60000],
            'zero is passed through' => [['connection_timeout' => 0, 'request_timeout' => 0], 0, 0],
        ];
    }

    private function getProtectedProperty(object $object, string $property)
    {
        $reflection = new \ReflectionProperty($object, $property);
        return $reflection->getValue($object);
    }

    public function testWebDriverWaits()
    {
        $fakeWd = Stub::make(self::WEBDRIVER_CLASS, ['wait' => Expected::exactly(16, fn() => new Maybe())]);
        $module = Stub::make(self::MODULE_CLASS, ['webDriver' => $fakeWd]);
        $module->waitForElement(WebDriverBy::partialLinkText('yeah'));
        $module->waitForElement(['id' => 'user']);
        $module->waitForElement(['css' => '.user']);
        $module->waitForElement('//xpath');

        $module->waitForElementVisible(WebDriverBy::partialLinkText('yeah'));
        $module->waitForElementVisible(['id' => 'user']);
        $module->waitForElementVisible(['css' => '.user']);
        $module->waitForElementVisible('//xpath');

        $module->waitForElementNotVisible(WebDriverBy::partialLinkText('yeah'));
        $module->waitForElementNotVisible(['id' => 'user']);
        $module->waitForElementNotVisible(['css' => '.user']);
        $module->waitForElementNotVisible('//xpath');

        $module->waitForElementClickable(WebDriverBy::partialLinkText('yeah'));
        $module->waitForElementClickable(['id' => 'user']);
        $module->waitForElementClickable(['css' => '.user']);
        $module->waitForElementClickable('//xpath');
    }
}
