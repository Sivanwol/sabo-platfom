<?php

namespace Tests;

use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Support\Collection;
use Laravel\Dusk\TestCase as BaseTestCase;

abstract class DuskTestCase extends BaseTestCase
{
    protected const CHROME_BINARY = '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        if (blank($_ENV['DUSK_DRIVER_URL'] ?? env('DUSK_DRIVER_URL'))) {
            static::useChromedriver((string) realpath(__DIR__.'/../vendor/laravel/dusk/bin/chromedriver-mac-intel'));
            static::startChromeDriver(['--port=9515']);
            usleep(250000);
        }
    }

    public static function tearDownAfterClass(): void
    {
        static::stopChromeDriver();

        parent::tearDownAfterClass();
    }

    protected function driver(): RemoteWebDriver
    {
        $options = new ChromeOptions;

        if (is_file(self::CHROME_BINARY)) {
            $options->setBinary(self::CHROME_BINARY);
        }

        $options->addArguments(collect([
            $this->shouldStartMaximized() ? '--start-maximized' : '--window-size=1920,1080',
            '--disable-dev-shm-usage',
            '--disable-search-engine-choice-screen',
            '--no-sandbox',
            '--disable-smooth-scrolling',
        ])->unless($this->hasHeadlessDisabled(), function (Collection $items) {
            return $items->merge([
                '--disable-gpu',
                '--headless=new',
            ]);
        })->all());

        return RemoteWebDriver::create(
            $_ENV['DUSK_DRIVER_URL'] ?? env('DUSK_DRIVER_URL') ?? 'http://localhost:9515',
            DesiredCapabilities::chrome()->setCapability(
                ChromeOptions::CAPABILITY, $options
            )
        );
    }
}
