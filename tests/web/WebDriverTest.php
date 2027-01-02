<?php

declare(strict_types=1);

namespace Tests\Web;

use Codeception\Module\WebDriver;
use Codeception\Stub;
use Codeception\Stub\Expected;
use data;
use Facebook\WebDriver\Cookie;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverKeys;
use PHPUnit\Framework\Assert;

final class WebDriverTest extends TestsForBrowsers
{
    protected ?WebDriver $module;

    /**
     * @var RemoteWebDriver
     */
    protected $webDriver;

    public const MODULE_CLASS = 'Codeception\Module\WebDriver';
    public const WEBDRIVER_CLASS = 'Facebook\WebDriver\Remote\RemoteWebDriver';

    public function _before()
    {
        $this->module = $this->getModule('WebDriver');
        $this->webDriver = &$this->getModule('WebDriver')->webDriver;
    }

    public function _after()
    {
        data::clean();
    }

    public function testClickEventOnCheckbox()
    {
        $this->module->amOnPage('/form/checkbox');
        $this->module->uncheckOption('#checkin');
        $this->module->dontSee('ticked', '#notice');
        $this->module->checkOption('#checkin');
        $this->module->see('ticked', '#notice');
    }

    public function testAcceptPopup()
    {
        $this->notForPhantomJS();
        $this->module->amOnPage('/form/popup');
        $this->module->click('Confirm');
        $this->module->acceptPopup();
        $this->module->see('Yes', '#result');
    }

    public function testCancelPopup()
    {
        $this->notForPhantomJS();
        $this->module->amOnPage('/form/popup');
        $this->module->click('Confirm');
        $this->module->cancelPopup();
        $this->module->see('No', '#result');
    }

    public function testSelectByCss()
    {
        $this->module->amOnPage('/form/select');
        $this->module->selectOption('form select[name=age]', '21-60');
        $this->module->click('Submit');
        $form = data::get('form');
        $this->assertSame('adult', $form['age']);
    }

    public function testSelectInvalidOptionForSecondSelectFails()
    {
        $this->shouldFail();
        $this->module->amOnPage('/form/select_second');
        $this->module->selectOption('#select2', 'Value2');
    }

    public function testSeeInPopup()
    {
        $this->notForPhantomJS();
        $this->module->amOnPage('/form/popup');
        $this->module->click('Alert');
        $this->module->seeInPopup('Really?');
        $this->module->cancelPopup();
    }

    public function testFailedSeeInPopup()
    {
        $this->notForPhantomJS();
        $this->expectException('\PHPUnit\Framework\AssertionFailedError');
        $this->expectExceptionMessageMatches('~\'Really\?\'.* contains "Different text"~');
        $this->module->amOnPage('/form/popup');
        $this->module->click('Alert');
        $this->module->seeInPopup('Different text');
        $this->module->cancelPopup();
    }

    public function testDontSeeInPopup()
    {
        $this->notForPhantomJS();
        $this->module->amOnPage('/form/popup');
        $this->module->click('Alert');
        $this->module->dontSeeInPopup('Different text');
        $this->module->cancelPopup();
    }

    public function testFailedDontSeeInPopup()
    {
        $this->notForPhantomJS();
        $this->expectException('\PHPUnit\Framework\AssertionFailedError');
        $this->expectExceptionMessageMatches('~\'Really\?\'.* does not contain "Really\?"~');
        $this->module->amOnPage('/form/popup');
        $this->module->click('Alert');
        $this->module->dontSeeInPopup('Really?');
        $this->module->cancelPopup();
    }

    public function testScreenshot()
    {
        $this->module->amOnPage('/');
        @unlink(\Codeception\Configuration::outputDir() . 'testshot.png');
        $testName = "debugTest";

        $this->module->makeScreenshot($testName);
        $this->assertFileExists(\Codeception\Configuration::outputDir() . 'debug/' . $testName . '.png');
        @unlink(\Codeception\Configuration::outputDir() . 'debug/' . $testName . '.png');

        $this->module->_saveScreenshot(\Codeception\Configuration::outputDir() . 'testshot.png');
        $this->assertFileExists(\Codeception\Configuration::outputDir() . 'testshot.png');
        @unlink(\Codeception\Configuration::outputDir() . 'testshot.png');
    }

    public function testElementScreenshot()
    {
        $this->module->amOnPage('/');
        @unlink(\Codeception\Configuration::outputDir() . 'testelementshot.png');
        $testName = "debugTestElement";

        $this->module->makeElementScreenshot('#area4', $testName);
        $this->assertFileExists(\Codeception\Configuration::outputDir() . 'debug/' . $testName . '.png');
        @unlink(\Codeception\Configuration::outputDir() . 'debug/' . $testName . '.png');

        $this->module->_saveElementScreenshot('#area4', \Codeception\Configuration::outputDir() . 'testshot.png');
        $this->assertFileExists(\Codeception\Configuration::outputDir() . 'testshot.png');
        @unlink(\Codeception\Configuration::outputDir() . 'testelementshot.png');
    }

    public function testSnapshot()
    {
        $this->module->amOnPage('/');
        @unlink(\Codeception\Configuration::outputDir() . 'testshot.png');
        $testName = "debugTest";

        $this->module->makeHtmlSnapshot($testName);
        $this->assertFileExists(\Codeception\Configuration::outputDir() . 'debug/' . $testName . '.html');
        @unlink(\Codeception\Configuration::outputDir() . 'debug/' . $testName . '.html');
    }

    /**
     * @env chrome
     */
    public function testSubmitForm()
    {
        $this->module->amOnPage('/form/complex');
        $this->module->submitForm('form', [
                'name' => 'Davert',
                'age' => 'child',
                'terms' => 'agree',
                'description' => 'My Bio'
        ]);
        $form = data::get('form');
        $this->assertSame('Davert', $form['name']);
        $this->assertSame('kill_all', $form['action']);
        $this->assertSame('My Bio', $form['description']);
        $this->assertSame('agree', $form['terms']);
        $this->assertSame('child', $form['age']);
    }

    /**
     * @env chrome
     */
    public function testSubmitFormWithNumbers()
    {
        $this->module->amOnPage('/form/complex');
        $this->module->submitForm('form', [
            'name' => 'Davert',
            'age' => 'child',
            'terms' => 'agree',
            'description' => 10
        ]);
        $form = data::get('form');
        $this->assertSame('Davert', $form['name']);
        $this->assertSame('kill_all', $form['action']);
        $this->assertSame('10', $form['description']);
        $this->assertSame('agree', $form['terms']);
        $this->assertSame('child', $form['age']);
    }

    /**
     * @env chrome
     * @dataProvider strictSelectorProvider
     */
    public function testSubmitFormWithButtonAsStrictSelector(array $selector)
    {
        $this->module->amOnPage('/form/strict_selectors');
        $this->module->submitForm('form', [
                'name' => 'Davert',
                'age' => 'child',
                'terms' => 'agree',
                'description' => 'My Bio'
        ], $selector);

        $form = data::get('form');

        $this->assertSame('Davert', $form['name']);
        $this->assertSame('kill_all', $form['action']);
        $this->assertSame('My Bio', $form['description']);
        $this->assertSame('agree', $form['terms']);
        $this->assertSame('child', $form['age']);
    }

    public function strictSelectorProvider()
    {
        return [
            'by id' => [['id' => 'submit_button']],
            'by name' => [['name' => 'submit_button_name']],
            'by css' => [['css' => 'form #submit_button']],
            'by xpath' => [['xpath' => '//*[@id="submit_button"]']],
            'by link' => [['link' => 'Submit']],
            'by class' => [['class' => 'button']],
        ];
    }

    /**
     * @env chrome
     * @dataProvider webDriverByProvider
     */
    public function testSubmitFormWithButtonAsWebDriverBy(WebDriverBy $selector)
    {
        $this->module->amOnPage('/form/strict_selectors');
        $this->module->submitForm('form', [
                'name' => 'Davert',
                'age' => 'child',
                'terms' => 'agree',
                'description' => 'My Bio'
        ], $selector);

        $form = data::get('form');

        $this->assertSame('Davert', $form['name']);
        $this->assertSame('kill_all', $form['action']);
        $this->assertSame('My Bio', $form['description']);
        $this->assertSame('agree', $form['terms']);
        $this->assertSame('child', $form['age']);
    }

    public function webDriverByProvider()
    {
        return [
            'by id' => [WebDriverBy::id('submit_button')],
            'by name' => [WebDriverBy::name('submit_button_name')],
            'by css selector' => [WebDriverBy::cssSelector('form #submit_button')],
            'by xpath' => [WebDriverBy::xpath('//*[@id="submit_button"]')],
            'by link text' => [WebDriverBy::linkText('Submit')],
            'by class name' => [WebDriverBy::className('button')],
        ];
    }

    public function testRadioButtonByValue()
    {
        $this->module->amOnPage('/form/radio');
        $this->module->selectOption('form', 'disagree');
        $this->module->click('Submit');
        $form = data::get('form');
        $this->assertSame('disagree', $form['terms']);
    }

    public function testRadioButtonByLabelOnContext()
    {
        $this->module->amOnPage('/form/radio');
        $this->module->selectOption('form input', 'Get Off');
        $this->module->seeOptionIsSelected('form input', 'disagree');
        $this->module->dontSeeOptionIsSelected('form input', 'agree');
        $this->module->click('Submit');
        $form = data::get('form');
        $this->assertSame('disagree', $form['terms']);
    }

    public function testRadioButtonByLabel()
    {
        $this->module->amOnPage('/form/radio');
        $this->module->checkOption('Get Off');
        $this->module->click('Submit');
        $form = data::get('form');
        $this->assertSame('disagree', $form['terms']);
    }


    public function testRawSelenium()
    {
        $this->module->amOnPage('/');
        $this->module->executeInSelenium(function ($webdriver) {
            $webdriver->findElement(WebDriverBy::id('link'))->click();
        });
        $this->module->seeCurrentUrlEquals('/info');
    }

    /**
     * @env chrome
     */
    public function testKeys()
    {
        $this->module->amOnPage('/form/field');
        $this->module->pressKey('#name', ['ctrl', 'a'], WebDriverKeys::DELETE);
        $this->module->pressKey('#name', 'test', ['shift', '111']);
        $this->module->pressKey('#name', '1');
        $this->module->seeInField('#name', 'test!!!1');
    }

    public function testWait()
    {
        $this->module->amOnPage('/');
        $time = time();
        $this->module->wait(3);
        $this->assertGreaterThanOrEqual($time + 3, time());
    }


    public function testSelectInvalidOptionFails()
    {
        $this->shouldFail();
        $this->module->amOnPage('/form/select');
        $this->module->selectOption('#age', '13-22');
    }

    public function testAppendFieldSelect()
    {
        $this->module->amOnPage('/form/select_multiple');
        $this->module->selectOption('form #like', 'eat');
        $this->module->appendField('form #like', 'code');
        $this->module->click('Submit');
        $form = data::get('form');
        $this->assertEmpty(array_diff($form['like'], ["eat", "code"]));
    }

    public function testAppendFieldSelectFails()
    {
        $this->shouldFail();
        $this->module->amOnPage('/form/select_multiple');
        $this->module->appendField('form #like', 'code123');
    }

    public function testAppendFieldTextarea()
    {
        $this->module->amOnPage('/form/textarea');
        $this->module->fillField('form #description', 'eat');
        $this->module->appendField('form #description', ' code');
        $this->module->click('Submit');
        $form = data::get('form');
        $this->assertSame('eat code', $form['description']);
    }

    public function testTypeOnTextarea()
    {
        $this->module->amOnPage('/form/textarea');
        $this->module->fillField('form #description', '');
        $this->module->type('Hello world');
        $this->module->click('Submit');
        $form = data::get('form');
        $this->assertSame('Hello world', $form['description']);
    }

    public function testAppendFieldTextareaFails()
    {
        $this->shouldFail();
        $this->module->amOnPage('/form/textarea');
        $this->module->appendField('form #description123', ' code');
    }

    public function testAppendFieldText()
    {
        $this->module->amOnPage('/form/field');
        $this->module->appendField('form #name', ' code');
        $this->module->click('Submit');
        $form = data::get('form');
        $this->assertSame('OLD_VALUE code', $form['name']);
    }

    public function testTypeOnTextField()
    {

        $this->module->amOnPage('/form/field');
        $this->module->fillField('form #name', '');
        $this->module->type('Hello world');
        $this->module->click('Submit');
        $form = data::get('form');
        $this->assertSame('Hello world', $form['name']);
    }

    public function testAppendFieldTextFails()
    {
        $this->shouldFail();
        $this->module->amOnPage('/form/field');
        $this->module->appendField('form #name123', ' code');
    }

    public function testAppendFieldCheckboxByValue()
    {
        $this->module->amOnPage('/form/checkbox');
        $this->module->appendField('form input[name=terms]', 'agree');
        $this->module->click('Submit');
        $form = data::get('form');
        $this->assertSame('agree', $form['terms']);
    }

    public function testAppendFieldCheckboxByValueFails()
    {
        $this->shouldFail();
        $this->module->amOnPage('/form/checkbox');
        $this->module->appendField('form input[name=terms]', 'agree123');
    }

    public function testAppendFieldCheckboxByLabel()
    {
        $this->module->amOnPage('/form/checkbox');
        $this->module->appendField('form input[name=terms]', 'I Agree');
        $this->module->click('Submit');
        $form = data::get('form');
        $this->assertSame('agree', $form['terms']);
    }

    public function testAppendFieldCheckboxByLabelFails()
    {
        $this->shouldFail();
        $this->module->amOnPage('/form/checkbox');
        $this->module->appendField('form input[name=terms]', 'I Agree123');
    }

    public function testAppendFieldRadioButtonByValue()
    {
        $this->module->amOnPage('/form/radio');
        $this->module->appendField('form input[name=terms]', 'disagree');
        $this->module->click('Submit');
        $form = data::get('form');
        $this->assertSame('disagree', $form['terms']);
    }

    public function testAppendFieldRadioButtonByValueFails()
    {
        $this->shouldFail();
        $this->module->amOnPage('/form/radio');
        $this->module->appendField('form input[name=terms]', 'disagree123');
    }

    public function testAppendFieldRadioButtonByLabel()
    {
        $this->module->amOnPage('/form/radio');
        $this->module->appendField('form input[name=terms]', 'Get Off');
        $this->module->click('Submit');
        $form = data::get('form');
        $this->assertSame('disagree', $form['terms']);
    }

    public function testAppendFieldRadioButtonByLabelFails()
    {
        $this->shouldFail();
        $this->module->amOnPage('/form/radio');
        $this->module->appendField('form input[name=terms]', 'Get Off123');
    }

    //
    /**
     * @Issue https://github.com/Codeception/Codeception/pull/875
     * @env chrome
     */
    public function testFillPasswordOnFormSubmit()
    {
        $this->module->amOnPage('/form/complex');
        $this->module->submitForm('form', [
           'password' => '123456'
        ]);
        $form = data::get('form');
        $this->assertSame('123456', $form['password']);
    }

    /**
     * @env chrome
     */
    public function testEmptyFormSubmit()
    {
        $this->shouldFail();
        $this->module->amOnPage('/form/complex');
        $this->module->submitForm('form111', []);
    }

    public function testWebDriverByLocators()
    {
        $this->module->amOnPage('/login');
        $this->module->seeElement(WebDriverBy::id('submit-label'));
        $this->module->seeElement(WebDriverBy::name('password'));
        $this->module->seeElement(WebDriverBy::className('optional'));
        $this->module->seeElement(WebDriverBy::cssSelector('form.global_form_box'));
        $this->module->seeElement(WebDriverBy::xpath(\Codeception\Util\Locator::tabIndex(4)));
        $this->module->fillField(WebDriverBy::name('password'), '123456');
        $this->module->amOnPage('/form/select');
        $this->module->selectOption(WebDriverBy::name('age'), 'child');
        $this->module->amOnPage('/form/checkbox');
        $this->module->checkOption(WebDriverBy::name('terms'));
        $this->module->amOnPage('/');
        $this->module->seeElement(WebDriverBy::linkText('Test'));
        $this->module->click(WebDriverBy::linkText('Test'));
        $this->seeCurrentUrlEqualsAfterLoading('/form/hidden');
    }

    public function testSeeVisible()
    {
        $this->module->amOnPage('/info');
        $this->module->dontSee('Invisible text');
        $this->module->dontSee('Invisible', '.hidden');
        $this->module->seeInPageSource('Invisible text');
    }

    public function testSeeInvisible()
    {
        $this->shouldFail();
        $this->module->amOnPage('/info');
        $this->module->see('Invisible text');
    }

    public function testFailWebDriverByLocator()
    {
        $this->shouldFail();
        $this->module->amOnPage('/form/checkbox');
        $this->module->checkOption(WebDriverBy::name('age'));
    }

    // fails in PhpBrowser :(
    public function testSubmitUnchecked()
    {
        $this->module->amOnPage('/form/unchecked');
        $this->module->seeCheckboxIsChecked('#checkbox');
        $this->module->uncheckOption('#checkbox');
        $this->module->click('#submit');
        // The click may return before the submitted form's page has loaded
        $this->module->waitForText('0', 10, '#notice');
    }

    public function testCreateCeptScreenshotFail()
    {
        $fakeWd = Stub::make('\Facebook\WebDriver\Remote\RemoteWebDriver', [
            'takeScreenshot' => Expected::once(function () {
            }),
            'getPageSource' => Expected::once(function () {
            }),
            'manage' => Stub::make('\Facebook\WebDriver\WebDriverOptions', [
                'getAvailableLogTypes' => Expected::atLeastOnce(fn() => []),
            ]),
        ]);
        $module = Stub::make(self::MODULE_CLASS, ['webDriver' => $fakeWd]);
            $cept = (new \Codeception\Test\Cept('loginCept', 'loginCept.php'));
        $module->_failed($cept, new \PHPUnit\Framework\AssertionFailedError());
    }

    public function testWaitForElement()
    {
        $this->module->amOnPage('/form/timeout');
        $this->module->waitForElement('#btn');
        $this->module->click('Click');
        $this->module->see('Hello');
    }

    public function testImplicitWait()
    {
        $this->module->_reconfigure(['wait' => 5]);
        $this->module->amOnPage('/form/timeout');
        $this->module->click('#btn');
        $this->module->see('Hello');
    }


    public function testBug1467()
    {
        $this->module->amOnPage('/form/bug1467');
        $this->module->selectOption('form[name=form2] input[name=first_test_radio]', 'Yes');
        $this->module->selectOption('form[name=form2] input[name=second_test_radio]', 'No');
        $this->module->seeOptionIsSelected('form[name=form2] input[name=first_test_radio]', 'Yes');
        $this->module->seeOptionIsSelected('form[name=form2] input[name=second_test_radio]', 'No');

        // shouldn't have touched form1 at all
        $this->module->dontSeeOptionIsSelected('form[name=form1] input[name=first_test_radio]', 'No');
        $this->module->dontSeeOptionIsSelected('form[name=form1] input[name=first_test_radio]', 'Yes');
        $this->module->dontSeeOptionIsSelected('form[name=form1] input[name=second_test_radio]', 'No');
        $this->module->dontSeeOptionIsSelected('form[name=form1] input[name=second_test_radio]', 'Yes');
    }
    /**
     * @Issue 1598
     */
    public function testWaitForTextBug1598()
    {
        $this->module->amOnPage('/form/bug1598');
        $this->module->waitForText('12,345', 10, '#field');
    }

    public function testSeeElementMalformedWdLocator()
    {
        $this->expectException('Codeception\Exception\MalformedLocatorException');
        $this->module->amOnPage('/');
        $this->module->seeElement(WebDriverBy::xpath('H---EY!'));
    }

    public function testBug1637()
    {
        $this->module->amOnPage('/form/bug1637');

        // confirm that options outside a form are still selectable
        $this->module->selectOption('input[name=first_test_radio]', 'Yes');

        // confirm that it did what we expected and did not do anything else
        $this->module->seeOptionIsSelected('input[name=first_test_radio]', 'Yes');
        $this->module->dontSeeOptionIsSelected('input[name=first_test_radio]', 'No');
    }

    public function testBug2046()
    {
        $this->module->webDriver = null;
        $this->module->_saveScreenshot(\Codeception\Configuration::outputDir() . 'testshot.png');
    }

    public function testSessionSnapshots()
    {
        $this->notForPhantomJS();
        $this->module->amOnPage('/');
        $this->module->setCookie('PHPSESSID', '123456', ['path' => '/']);
        $this->module->saveSessionSnapshot('login');
        $this->module->seeCookie('PHPSESSID');
        $this->webDriver->manage()->deleteAllCookies();
        $this->module->dontSeeCookie('PHPSESSID');
        $this->module->loadSessionSnapshot('login');
        $this->module->seeCookie('PHPSESSID');
    }

    public function testSessionSnapshotsAreDeleted()
    {
        $this->notForPhantomJS();
        $this->module->amOnPage('/');
        $this->module->setCookie('PHPSESSID', '123456', ['path' => '/']);
        $this->module->saveSessionSnapshot('login');
        $this->webDriver->manage()->deleteAllCookies();
        $this->module->deleteSessionSnapshot('login');
        $this->assertFalse($this->module->loadSessionSnapshot('login'));
        $this->module->dontSeeCookie('PHPSESSID');
    }

    public function testSaveSessionSnapshotsExcludeInvalidCookieDomains()
    {
        $this->notForPhantomJS();
        $fakeWdOptions = Stub::make('\Facebook\WebDriver\WebDriverOptions', [
            'getCookies' => Expected::atLeastOnce(fn() => [
                Cookie::createFromArray([
                    'name' => 'PHPSESSID',
                    'value' => '123456',
                    'path' => '/',
                ]),
                Cookie::createFromArray([
                    'name' => '3rdParty',
                    'value' => '_value_',
                    'path' => '/',
                    'domain' => '.3rd-party.net',
                ])
            ]),
        ]);

        $fakeWd = Stub::make(self::WEBDRIVER_CLASS, [
            'manage' => Expected::atLeastOnce(fn() => $fakeWdOptions),
        ]);

        // Mock the WebDriverOptions::getCookies() method on the first call to introduce a 3rd-party cookie
        // which has to be ignored when saving a snapshot.
        $originalWebDriver = $this->module->webDriver;
        $this->module->webDriver = $fakeWd;

        $this->module->seeCookie('PHPSESSID');
        $this->module->seeCookie('3rdParty');
        $this->module->saveSessionSnapshot('login');

        // Restore the original WebDriver
        $this->module->webDriver = $originalWebDriver;

        $this->webDriver->manage()->deleteAllCookies();
        $this->module->dontSeeCookie('PHPSESSID');
        $this->module->dontSeeCookie('3rdParty');
        $this->module->amOnPage('/');
        $this->module->loadSessionSnapshot('login');
        $this->module->seeCookie('PHPSESSID');
        $this->module->dontSeeCookie('3rdParty');
    }

    public function testSeeInFieldTextarea()
    {
        $this->module->amOnPage('/form/textarea');
        //make sure we see 'sunrise' which is the default text in the textarea
        $this->module->seeInField('#description', 'sunrise');

        if ($this->notForSelenium()) {
            $this->module->seeInField('#whitespaces', '        no_whitespaces    ');
        }
        $this->module->seeInField('#whitespaces', 'no_whitespaces');

        //fill in some new text and see if we can see it
        $textarea_value = 'test string';
        $this->module->fillField('#description', $textarea_value);
        $this->module->seeInField('#description', $textarea_value);
    }

    public function testSeeInFieldSelect()
    {
        $this->module->amOnPage('/form/select_second');

        if ($this->notForSelenium()) {
            $this->module->seeInField('#select2', '        no_whitespaces    ');
        }
        $this->module->seeInField('#select2', 'no_whitespaces');

        // select new option and check it
        $option_value = 'select2_value1';
        $this->module->selectOption('#select2', $option_value);
        $this->module->seeInField('#select2', $option_value);
    }

    /**
     * @env chrome
     */
    public function testAppendFieldDiv()
    {
        $this->notForPhantomJS();
        $this->module->amOnPage('/form/div_content_editable');
        //make sure we see 'sunrise' which is the default text in the textarea
        $this->module->see('sunrise', '#description');
        //fill in some new text and see if we can see it
        $textarea_value = 'moonrise';
        $this->module->appendField('#description', $textarea_value);
        $this->module->see('sunrise' . $textarea_value, '#description');
    }

    public function testOpenPageException()
    {
        if (!$this->module->_getConfig('restart')) {
            $this->markTestSkipped('works only on restarts');
        }
        parent::testOpenPageException();
    }

    public function testCookies()
    {
        $this->notForPhantomJS();
        parent::testCookies();
    }

    public function testSendingCookies()
    {
        $this->notForPhantomJS();
        parent::testSendingCookies();
    }



    public function testCookiesWithPath()
    {
        $this->notForPhantomJS();
        parent::testCookiesWithPath();
    }

    protected function notForPhantomJS()
    {
        if ($this->module->_getConfig('browser') == 'phantomjs') {
            $this->markTestSkipped('does not work for phantomjs');
        }
    }

    protected function notForSelenium()
    {
        if ($this->module->_getConfig('browser') != 'phantom') {
            $this->markTestSkipped('does not work for selenium');
        }
    }

    public function testScrollTo()
    {
        $this->module->amOnPage('/form/example18');
        $this->module->scrollTo('#clickme');
        $this->module->click('Submit');
        // The click may return before the submitted form's page has loaded
        $this->module->waitForText('Welcome to test app!');
    }

    /**
     * @Issue 2921
     */
    public function testSeeInFieldForTextarea()
    {
        $this->module->amOnPage('/form/bug2921');
        $this->module->seeInField('foo', 'bar baz');
    }

    /**
    * @Issue 4726
    */
    public function testClearField()
    {
        $this->module->amOnPage('/form/textarea');
        $this->module->fillField('#description', 'description');
        $this->module->clearField('#description');
        $this->module->dontSeeInField('#description', 'description');
    }

    public function testClickHashLink()
    {
        $this->module->amOnPage('/form/anchor');
        $this->module->click('Hash Link');
        $this->module->seeCurrentUrlEquals('/form/anchor#b');
    }

    /**
     * @Issue 3865
     */
    public function testClickNumericLink()
    {
        $this->module->amOnPage('/form/bug3865');
        $this->module->click('222');
        // The click may return before the next page has loaded
        $this->module->waitForText('Welcome to test app');
    }

    public function testClickHashButton()
    {
        $this->module->amOnPage('/form/anchor');
        $this->module->click('Hash Button');
        $this->module->seeCurrentUrlEquals('/form/anchor#c');
    }

    public function testSubmitHashForm()
    {
        $this->module->amOnPage('/form/anchor');
        $this->module->click('Hash Form');
        // The click may return before the submitted form's page has loaded
        $this->module->waitForJS('return location.hash === "#a";');
        $this->module->seeCurrentUrlEquals('/form/anchor#a');
    }

    public function testSubmitHashFormTitle()
    {
        $this->module->amOnPage('/form/anchor');
        $this->module->click('Hash Form Title');
        // The click may return before the submitted form's page has loaded
        $this->module->waitForJS('return location.hash === "#a";');
        $this->module->seeCurrentUrlEquals('/form/anchor#a');
    }

    public function testSubmitHashButtonForm()
    {
        $this->module->amOnPage('/form/anchor');
        $this->module->click('Hash Button Form');
        // The click may return before the submitted form's page has loaded
        $this->module->waitForJS('return location.hash === "#a";');
        $this->module->seeCurrentUrlEquals('/form/anchor#a');
    }

    /**
     * @group window
     * @env chrome
     */
    public function testMoveMouseOver()
    {
        $this->module->amOnPage('/form/click');

        $this->module->moveMouseOver(null, 123, 88);
        $this->module->clickWithLeftButton(null, 0, 0);
        $this->module->see('click, offsetX: 123 - offsetY: 88');

        $this->module->moveMouseOver(null, 10, 10);
        $this->module->clickWithLeftButton(null, 0, 0);
        $this->module->see('click, offsetX: 133 - offsetY: 98');

        $this->module->moveMouseOver('#element2');
        $this->module->clickWithLeftButton(null, 0, 0);
        $this->module->see('click, offsetX: 58 - offsetY: 158');

        // W3C WebDriver measures offsets from the element's center, see https://github.com/Codeception/module-webdriver/issues/38
        $this->module->moveMouseOver('#element2', 20, 30);
        $this->module->clickWithLeftButton(null, 0, 0);
        $this->module->see('click, offsetX: 78 - offsetY: 188');
    }

    /**
     * @group window
     * @env chrome
     */
    public function testLeftClick()
    {
        $this->module->amOnPage('/form/click');

        $this->module->clickWithLeftButton(null, 123, 88);
        $this->module->see('click, offsetX: 123 - offsetY: 88');

        $this->module->clickWithLeftButton('body');
        $this->module->see('click, offsetX: 300 - offsetY: 184');

        // W3C WebDriver measures offsets from the element's center, see https://github.com/Codeception/module-webdriver/issues/38
        $this->module->clickWithLeftButton('body', 50, 75);
        $this->module->see('click, offsetX: 350 - offsetY: 259');

        $this->module->clickWithLeftButton('body div');
        $this->module->see('click, offsetX: 58 - offsetY: 58');

        $this->module->clickWithLeftButton('#element2', 70, 75);
        $this->module->see('click, offsetX: 128 - offsetY: 233');
    }

    /**
     * @group window
     * @env chrome
     */
    public function testRightClick()
    {
        // actually not supported in phantomjs see https://github.com/ariya/phantomjs/issues/14005
        $this->notForPhantomJS();

        $this->module->amOnPage('/form/click');

        $this->module->clickWithRightButton(null, 123, 88);
        $this->module->see('context, offsetX: 123 - offsetY: 88');

        $this->module->clickWithRightButton('body');
        $this->module->see('context, offsetX: 300 - offsetY: 184');

        // W3C WebDriver measures offsets from the element's center, see https://github.com/Codeception/module-webdriver/issues/38
        $this->module->clickWithRightButton('body', 50, 75);
        $this->module->see('context, offsetX: 350 - offsetY: 259');

        $this->module->clickWithRightButton('body div');
        $this->module->see('context, offsetX: 58 - offsetY: 58');

        $this->module->clickWithRightButton('#element2', 70, 75);
        $this->module->see('context, offsetX: 128 - offsetY: 233');
    }

    public function testBrowserTabs()
    {
        $this->notForPhantomJS();
        $this->module->amOnPage('/form/example1');
        $this->module->openNewTab();
        $this->module->amOnPage('/form/example2');
        $this->module->openNewTab();
        $this->module->amOnPage('/form/example3');
        $this->module->openNewTab();
        $this->module->amOnPage('/form/example4');
        $this->module->openNewTab();
        $this->module->amOnPage('/form/example5');
        $this->module->closeTab();
        $this->module->seeInCurrentUrl('example4');
        $this->module->switchToPreviousTab(2);
        $this->module->seeInCurrentUrl('example2');
        $this->module->switchToNextTab();
        $this->module->seeInCurrentUrl('example3');
        $this->module->closeTab();
        $this->module->seeInCurrentUrl('example2');
        $this->module->switchToNextTab(2);
        $this->module->seeInCurrentUrl('example1');
        $this->module->seeNumberOfTabs(3);
        $this->module->closeTab();
        $this->module->seeNumberOfTabs(2);
        $this->module->closeTab();
    }

    public function testPerformOnWithArray()
    {
        $asserts = Assert::getCount();
        $this->module->amOnPage('/form/example1');
        $this->module->performOn('.rememberMe', [
            'see' => 'Remember me next time',
            'seeElement' => '#LoginForm_rememberMe',
            'dontSee' => 'Login'
        ]);
        $this->assertSame(3, Assert::getCount() - $asserts);
        $this->module->see('Login');
    }

    public function testPerformOnWithCallback()
    {
        $asserts = Assert::getCount();
        $this->module->amOnPage('/form/example1');
        $this->module->performOn('.rememberMe', function (WebDriver $I) {
            $I->see('Remember me next time');
            $I->seeElement('#LoginForm_rememberMe');
            $I->dontSee('Login');
        });
        $this->assertSame(3, Assert::getCount() - $asserts);
        $this->module->see('Login');
    }

    public function testPerformOnWithBuiltArray()
    {
        $asserts = Assert::getCount();
        $this->module->amOnPage('/form/example1');
        $this->module->performOn('.rememberMe', \Codeception\Util\ActionSequence::build()
            ->see('Remember me next time')
            ->seeElement('#LoginForm_rememberMe')
            ->dontSee('Login'));
        $this->assertSame(3, Assert::getCount() - $asserts);
        $this->module->see('Login');
    }

    public function testPerformOnWithArrayAndSimilarActions()
    {
        $asserts = Assert::getCount();
        $this->module->amOnPage('/form/example1');
        $this->module->performOn('.rememberMe', \Codeception\Util\ActionSequence::build()
            ->see('Remember me')
            ->see('next time')
            ->dontSee('Login'));
        $this->assertSame(3, Assert::getCount() - $asserts);
        $this->module->see('Login');
    }

    public function testPerformOnFail()
    {
        $this->shouldFail();
        $this->module->amOnPage('/form/example1');
        $this->module->performOn('.rememberMe', \Codeception\Util\ActionSequence::build()
            ->seeElement('#LoginForm_rememberMe')
            ->see('Remember me tomorrow'));
    }

    public function testPerformOnFail2()
    {
        $this->shouldFail();
        $this->module->amOnPage('/form/example1');
        $this->module->performOn('.rememberMe', ['see' => 'Login']);
    }

    public function testPerformOnClick()
    {
        $this->module->amOnPage('/');
        // #area2 contains a link with the exact text "Test", which would be preferred outside of #area1
        $this->module->performOn('#area1', ['click' => 'Test']);
        $this->seeInCurrentUrlAfterLoading('/form/file');
    }

    public function testPerformOnClickWithContext()
    {
        $this->shouldFail();
        $this->module->amOnPage('/');
        $this->module->performOn('#area1', ['click' => ['Test', '#area2']]);
    }

    public function testPerformOnCheckOption()
    {
        $this->module->amOnPage('/form/checkbox_context');
        $this->module->performOn('.nested', ['checkOption' => 'input[type=checkbox]']);
        $this->module->seeCheckboxIsChecked('#second');
        $this->module->dontSeeCheckboxIsChecked('#first');
    }

    public function testPerformOnCheckOptionByLabel()
    {
        $this->module->amOnPage('/form/checkbox_context');
        // Both checkboxes have the same label
        $this->module->performOn('.nested', ['checkOption' => 'Remember me']);
        $this->module->seeCheckboxIsChecked('#second');
        $this->module->dontSeeCheckboxIsChecked('#first');
    }

    public function testPerformOnSelectRadioOption()
    {
        $this->module->amOnPage('/form/checkbox_context');
        $this->module->performOn('.nested', ['selectOption' => ['input[type=radio]', 'yes']]);
        $this->module->seeCheckboxIsChecked('#inner-yes');
        $this->module->dontSeeCheckboxIsChecked('#outer-yes');
    }

    public function testPerformOnNested()
    {
        $this->module->amOnPage('/');
        $this->module->performOn('#area1', function (WebDriver $I) {
            // The first link of the page is "More info", outside of #area1
            $I->performOn('a', ['see' => 'Test Link']);
            // The context of the outer performOn() is restored
            $I->dontSee('Document-Relative Link');
        });
        $this->module->see('Document-Relative Link');
    }

    public function testPerformOnTimeout()
    {
        $this->expectException(\Facebook\WebDriver\Exception\TimeoutException::class);
        $this->expectExceptionMessage("Element '#missing' was not found within 1 seconds");
        $this->module->amOnPage('/');
        $this->module->performOn('#missing', ['see' => 'Test'], 1);
    }

    public function testPerformOnRestoresContextOnFailure()
    {
        $this->module->amOnPage('/');
        try {
            $this->module->performOn('#area1', ['see' => 'Document-Relative Link']);
            $this->fail('performOn() should have failed');
        } catch (\PHPUnit\Framework\AssertionFailedError $e) {
            $this->assertStringContainsString('Document-Relative Link', $e->getMessage());
        }
        $this->module->see('Document-Relative Link');
    }

    public function testPerformOnShadowRoot()
    {
        $this->module->amOnPage('/form/shadow_dom');
        $this->module->performOnShadowRoot('#widget', function (WebDriver $I) {
            $I->see('Hello from the shadow DOM');
            $I->see('Slotted text');
            $I->dontSee('Light DOM text');
            $I->seeElement('#shadow-link');
            $I->seeElement('.greeting');
            $I->seeElement(['name' => 'shadow_field']);
            $I->seeElement(WebDriverBy::tagName('button'));
            // "nav" is valid CSS and XPath: it must not be searched as XPath, which browsers reject in shadow roots
            $I->dontSeeElement('nav');
            $I->seeLink('Shadow Link', '/info');
            // The link with the same text outside of the shadow root isn't counted
            $I->seeNumberOfElements('a', 1);
        });
        $this->module->see('Light DOM text');
        $this->module->dontSeeElement('#shadow-link');
    }

    public function testPerformOnShadowRootInteractions()
    {
        $this->module->amOnPage('/form/shadow_dom');
        $this->module->performOnShadowRoot('#widget', function (WebDriver $I) {
            $I->click('#shadow-button');
            $I->see('Shadow Button clicked');
            $I->fillField('#shadow-input', 'by CSS');
            $I->seeInField('#shadow-input', 'by CSS');
            $I->fillField('shadow_field', 'by name');
            $I->seeInField('shadow_field', 'by name');
            $I->fillField('title', 'not the slot');
            $I->seeInField('#shadow-title', 'not the slot');
            $I->fillField("tab\t\"quoted\"", 'escaped');
            $I->seeInField('#shadow-escaped', 'escaped');
            $I->checkOption('#shadow-checkbox');
            $I->seeCheckboxIsChecked('#shadow-checkbox');
        });
    }

    public function testPerformOnShadowRootClickLinkByText()
    {
        $this->module->amOnPage('/form/shadow_dom');
        // The link with the same text outside of the shadow root leads to /form/file
        $this->module->performOnShadowRoot('#widget', ['click' => 'Shadow Link']);
        $this->seeInCurrentUrlAfterLoading('/info');
    }

    public function testPerformOnInsideShadowRoot()
    {
        $this->module->amOnPage('/form/shadow_dom');
        $this->module->performOnShadowRoot('#widget', function (WebDriver $I) {
            // XPath works inside an element of the shadow root: text and labels can be used
            $I->performOn('#shadow-wrapper', function (WebDriver $I) {
                $I->click('Shadow Button');
                $I->see('Shadow Button clicked');
                $I->fillField('Shadow Field', 'by label');
                $I->seeInField('Shadow Field', 'by label');
                $I->checkOption('Shadow Checkbox');
                $I->seeCheckboxIsChecked('#shadow-checkbox');
            });
        });
    }

    public function testPerformOnNestedShadowRoot()
    {
        $this->module->amOnPage('/form/shadow_dom');
        $this->module->performOnShadowRoot('#widget', function (WebDriver $I) {
            $I->performOnShadowRoot('nested-widget', [
                'see' => 'Nested shadow text',
                'dontSee' => 'Hello from the shadow DOM',
                'seeElement' => '.nested',
            ]);
            // The context of the outer performOnShadowRoot() is restored
            $I->seeElement('#shadow-link');
        });
    }

    public function testPerformOnClosedShadowRoot()
    {
        $this->module->amOnPage('/form/shadow_dom');
        $this->module->performOnShadowRoot('#closed-widget', [
            'seeElement' => 'span',
            'see' => ['Closed shadow text', 'span'],
        ]);
    }

    public function testPerformOnClosedShadowRootRequiresSelectorForText()
    {
        // Without a selector, dontSee() would pass even though the text is there
        $this->expectException(\Codeception\Exception\ModuleException::class);
        $this->expectExceptionMessage('The text of a closed shadow root is unknown');
        $this->module->amOnPage('/form/shadow_dom');
        $this->module->performOnShadowRoot('#closed-widget', ['dontSee' => 'Closed shadow text']);
    }

    public function testPerformOnShadowRootFindsButtonByTextOnlyInsideAnElement()
    {
        $this->shouldFail();
        $this->module->amOnPage('/form/shadow_dom');
        $this->module->performOnShadowRoot('#widget', ['click' => 'Shadow Button']);
    }

    public function testPerformOnShadowRootRejectsXPath()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('XPath is not supported inside a shadow root: //a');
        $this->module->amOnPage('/form/shadow_dom');
        $this->module->performOnShadowRoot('#widget', ['seeElement' => '//a']);
    }

    public function testPerformOnShadowRootWithoutShadowRoot()
    {
        $this->expectException(\Facebook\WebDriver\Exception\TimeoutException::class);
        $this->expectExceptionMessage("Element '#light-text' with a shadow root was not found within 1 seconds");
        $this->module->amOnPage('/form/shadow_dom');
        $this->module->performOnShadowRoot('#light-text', ['see' => 'Light DOM text'], 1);
    }

    public function testPerformOnLateShadowRoot()
    {
        $this->module->amOnPage('/form/shadow_dom');
        // The shadow root is attached one second after the page was loaded
        $this->module->performOnShadowRoot('#late-widget', ['see' => 'Late shadow text']);
    }

    public function testPerformOnShadowRootByValue()
    {
        $this->module->amOnPage('/form/shadow_dom');
        $this->module->performOnShadowRoot('#widget', function (WebDriver $I) {
            $I->selectOption('input[name=shadow_radio]', 'no');
            $I->seeOptionIsSelected('input[name=shadow_radio]', 'no');
            $I->dontSeeCheckboxIsChecked('#shadow-radio-yes');
            $I->appendField('#shadow-checkbox', 'agree');
            $I->seeCheckboxIsChecked('#shadow-checkbox');
            $I->appendField('#shadow-tag-checkbox', 'button');
            $I->seeCheckboxIsChecked('#shadow-tag-checkbox');
            $I->dontSee('Shadow Button clicked');
        });
    }

    public function testPerformOnShadowRootCheckOptionByName()
    {
        $this->module->amOnPage('/form/shadow_dom');
        $this->module->performOnShadowRoot('#widget', function (WebDriver $I) {
            $I->checkOption('shadow_checkbox');
            $I->seeCheckboxIsChecked('#shadow-checkbox');
            $I->uncheckOption('shadow_checkbox');
            $I->dontSeeCheckboxIsChecked('#shadow-checkbox');
        });
    }

    public function testPerformOnShadowRootClickMissingNumber()
    {
        // "2" is valid XPath but no CSS: this must fail with "not found", not with an XPath error
        $this->shouldFail();
        $this->module->amOnPage('/form/shadow_dom');
        $this->module->performOnShadowRoot('#widget', ['click' => '2']);
    }

    public function testSwitchToIframe()
    {
        $this->module->amOnPage('iframe');
        $this->module->switchToIFrame('content');
        $this->module->see('Lots of valuable data here');
        $this->module->switchToIFrame();
        $this->module->see('Iframe test');
        $this->module->switchToIFrame('iframe');
        $this->module->see('Lots of valuable data here');
        $this->module->switchToIFrame();
        $this->module->see('Iframe test');
        $this->module->switchToIFrame("//iframe[@name='content']");
        $this->module->see('Lots of valuable data here');
    }

    /**
     * @env chrome
     * @group window
     */
    public function testGrabPageSourceWhenNotOnPage()
    {
        $this->expectException('\Codeception\Exception\ModuleException');
        $this->expectExceptionMessage('Current url is blank, no page was opened');
        $this->module->grabPageSource();
    }

    public function testGrabPageSourceWhenOnPage()
    {
        $this->module->amOnPage('/minimal');
        $sourceExpected =
        <<<HTML
<!DOCTYPE html>
<html>
    <head>
        <title>
            Minimal page
        </title>
    </head>
    <body>
        <h1>
            Minimal page
        </h1>
    </body>
</html>

HTML
        ;
        $sourceActualRaw = $this->module->grabPageSource();
        // `Selenium` adds the `xmlns` attribute while `PhantomJS` does not do that.
        $sourceActual = str_replace('xmlns="http://www.w3.org/1999/xhtml"', '', $sourceActualRaw);
        $this->assertXmlStringEqualsXmlString($sourceExpected, $sourceActual);
    }

    public function testChangingCapabilities()
    {
        $this->notForPhantomJS();
        $this->assertNotTrue($this->module->webDriver->getCapabilities()->getCapability('acceptInsecureCerts'));
        $this->module->_closeSession();
        $this->module->_capabilities(function ($current) {
            $current['acceptInsecureCerts'] = true;
            return new DesiredCapabilities($current);
        });
        $this->assertNotTrue($this->module->webDriver->getCapabilities()->getCapability('acceptInsecureCerts'));
        $this->module->_initializeSession();
        $this->assertTrue($this->module->webDriver->getCapabilities()->getCapability('acceptInsecureCerts'));
    }

    /**
     * @dataProvider strictBug4846Provider
    **/
    public function testBug4846($selector)
    {
        $this->module->amOnPage('/');
        $this->module->see('Welcome to test app!', $selector);
        $this->module->dontSee('You cannot see that', $selector);
    }

    public function strictBug4846Provider()
    {
        return [
            'by id' => ['h1'],
            'by css' => [['css' => 'body h1']],
            'by xpath' => ['//body/h1'],
        ];
    }
}
