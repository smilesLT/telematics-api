<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ReportControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        $em->createQuery('DELETE FROM App\Entity\TelemetryRecord')->execute();
        $em->createQuery('DELETE FROM App\Entity\Vehicle')->execute();
    }

    private function seedData(): void
    {
        $this->client->request(
            'POST',
            '/api/ingest',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'records' => [
                    [
                        'io' => [
                            '1' => 1781849860.0,
                            '2' => 54.6872,
                            '3' => 25.2797,
                            '216' => 128340000,
                            '86' => 47200000,
                            '231' => 'ABC',
                            '232' => '123',
                        ],
                    ],
                    [
                        'io' => [
                            '1' => 1781849920.0,
                            '2' => 54.6901,
                            '3' => 25.2830,
                            '216' => 128341200,
                            '86' => 47201500,
                        ],
                    ],
                ],
            ])
        );
    }

    public function testReportReturnsCorrectMetrics(): void
    {
        $this->seedData();

        $this->client->request('GET', '/api/report', [
            'vehicle' => 'ABC123',
            'from' => '2026-06-18T00:00:00+00:00',
            'to' => '2026-06-20T00:00:00+00:00',
        ]);

        $this->assertResponseStatusCodeSame(200);

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertSame('ABC123', $response['vehicle']);
        $this->assertSame(1.2, $response['distanceKm']);
        $this->assertSame(1.5, $response['fuelConsumedLitres']);
        $this->assertSame(2, $response['recordCount']);
    }

    public function testReportReturns404ForUnknownVehicle(): void
    {
        $this->client->request('GET', '/api/report', [
            'vehicle' => 'UNKNOWN',
            'from' => '2026-06-18T00:00:00+00:00',
            'to' => '2026-06-20T00:00:00+00:00',
        ]);

        $this->assertResponseStatusCodeSame(404);
    }

    public function testReportReturns400ForMissingParameters(): void
    {
        $this->client->request('GET', '/api/report', [
            'vehicle' => 'ABC123',
        ]);

        $this->assertResponseStatusCodeSame(400);
    }

    public function testReportReturns400WhenToBeforeFrom(): void
    {
        $this->client->request('GET', '/api/report', [
            'vehicle' => 'ABC123',
            'from' => '2026-06-20T00:00:00+00:00',
            'to' => '2026-06-18T00:00:00+00:00',
        ]);

        $this->assertResponseStatusCodeSame(400);

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertStringContainsString("'to' must be after 'from'", $response['violations'][0]);
    }
}
