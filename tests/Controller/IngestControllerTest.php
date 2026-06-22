<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class IngestControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        $em->createQuery('DELETE FROM App\Entity\TelemetryRecord')->execute();
        $em->createQuery('DELETE FROM App\Entity\Vehicle')->execute();
    }

    private function getValidPayload(): array
    {
        return [
            'records' => [
                [
                    'io' => [
                        '1' => 1781849860.548,
                        '2' => 54.6872,
                        '3' => 25.2797,
                        '4' => 112,
                        '24' => 0,
                        '239' => 1,
                        '240' => 0,
                        '21' => 4,
                        '216' => 128340000,
                        '86' => 47200000,
                        '231' => 'ABC',
                        '232' => '123',
                    ],
                ],
            ],
        ];
    }

    public function testIngestValidPayload(): void
    {
        $this->client->request(
            'POST',
            '/api/ingest',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($this->getValidPayload())
        );

        $this->assertResponseStatusCodeSame(202);

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertSame(1, $response['accepted']);
        $this->assertSame(0, $response['rejected']);
        $this->assertEmpty($response['errors']);
    }

    public function testIngestInvalidJson(): void
    {
        $this->client->request(
            'POST',
            '/api/ingest',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            'not valid json{'
        );

        $this->assertResponseStatusCodeSame(400);
    }

    public function testIngestEmptyRecords(): void
    {
        $this->client->request(
            'POST',
            '/api/ingest',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['records' => []])
        );

        $this->assertResponseStatusCodeSame(400);
    }

    public function testIngestMissingRegistrationNumber(): void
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
                            '1' => 1781849860.548,
                            '2' => 54.6872,
                            '3' => 25.2797,
                        ],
                    ],
                ],
            ])
        );

        $this->assertResponseStatusCodeSame(422);

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertSame(0, $response['accepted']);
        $this->assertSame(1, $response['rejected']);
    }
}
