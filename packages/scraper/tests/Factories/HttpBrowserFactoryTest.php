<?php

declare(strict_types=1);

namespace Turnmark\Scraper\Tests\Factories;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Turnmark\Scraper\Factories\HttpBrowserFactory;

/**
 * @author shimomo
 */
final class HttpBrowserFactoryTest extends TestCase
{
    /**
     * The lowest Chrome major the site was measured to answer without holding the request back.
     *
     * @var int
     */
    private const int MEASURED_TARPIT_FLOOR = 146;

    /**
     * @return void
     */
    #[Test]
    public function createClaimsTwoMajorsAheadOfTheAnchorOnTheAnchorDate(): void
    {
        $this->assertSame(162, $this->chromeMajorVersionOn('2027-01-05'));
    }

    /**
     * @return void
     */
    #[Test]
    public function createAdvancesOneMajorEveryTwoWeeks(): void
    {
        $this->assertSame(162, $this->chromeMajorVersionOn('2027-01-18'));
        $this->assertSame(163, $this->chromeMajorVersionOn('2027-01-19'));
        $this->assertSame(177, $this->chromeMajorVersionOn('2027-08-07'));
    }

    /**
     * The stable dates are those of Chrome's release schedule as of 2026-12-29.
     *
     * @return void
     */
    #[Test]
    public function createLeadsTheScheduledStableByTwoMajors(): void
    {
        foreach ([
            '2027-01-05' => 160,
            '2027-01-19' => 161,
            '2027-03-30' => 166,
            '2027-06-08' => 171,
            '2027-08-17' => 176,
        ] as $stableDate => $stableMajor) {
            $this->assertSame($stableMajor + 2, $this->chromeMajorVersionOn($stableDate), $stableDate);
        }
    }

    /**
     * @return void
     */
    #[Test]
    public function createNeverGoesBackwardsBeforeTheAnchor(): void
    {
        $this->assertSame(162, $this->chromeMajorVersionOn('2020-01-01'));
    }

    /**
     * @return void
     */
    #[Test]
    public function createStaysAboveTheMeasuredTarpitFloorForTheNextDecade(): void
    {
        $anchor = new DateTimeImmutable('2027-01-05');

        for ($days = 0; $days <= 3650; $days += 7) {
            $date = $anchor->modify('+' . $days . ' days')->format('Y-m-d');

            $this->assertGreaterThanOrEqual(
                self::MEASURED_TARPIT_FLOOR,
                $this->chromeMajorVersionOn($date),
                $date
            );
        }
    }

    /**
     * A user agent and client hint that name different majors are not something a real browser
     * sends.
     *
     * @return void
     */
    #[Test]
    public function createKeepsTheUserAgentAndClientHintOnTheSameVersion(): void
    {
        $httpBrowser = HttpBrowserFactory::create([], new DateTimeImmutable('2027-01-19'));

        $this->assertSame(
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/163.0.0.0 Safari/537.36',
            $httpBrowser->getServerParameter('HTTP_USER_AGENT')
        );
        $this->assertSame(
            '"Google Chrome";v="163", "Chromium";v="163", "Not)A;Brand";v="24"',
            $httpBrowser->getServerParameter('HTTP_SEC_CH_UA')
        );
    }

    /**
     * @return void
     */
    #[Test]
    public function createReadsTodayWhenNoDateIsGiven(): void
    {
        $this->assertSame(
            HttpBrowserFactory::create([], new DateTimeImmutable())->getServerParameter('HTTP_USER_AGENT'),
            HttpBrowserFactory::create()->getServerParameter('HTTP_USER_AGENT')
        );
    }

    /**
     * @return void
     */
    #[Test]
    public function createLetsExtraParametersOverrideTheVersionedHeaders(): void
    {
        $httpBrowser = HttpBrowserFactory::create(['HTTP_USER_AGENT' => 'Turnmark/1.0']);

        $this->assertSame('Turnmark/1.0', $httpBrowser->getServerParameter('HTTP_USER_AGENT'));
    }

    /**
     * @param non-empty-string $date
     * @return int
     */
    private function chromeMajorVersionOn(string $date): int
    {
        $userAgent = (string) HttpBrowserFactory::create([], new DateTimeImmutable($date))
            ->getServerParameter('HTTP_USER_AGENT');

        $this->assertSame(1, preg_match('/Chrome\/(\d+)\./', $userAgent, $matches), $userAgent);

        return (int) $matches[1];
    }
}
