<?php

/**
 * Copyright(c)2026 Boolts (https://boolts.com)
 *
 * Ce fichier fait partie d’un projet développé par Auxioma Web Agency pour l’entreprise Pastelit Co.
 * Tous droits réservés.
 *
 * Ce code source est la propriété exclusive de Auxioma Web Agency et Pastelit Co.
 * Toute reproduction, modification, distribution ou utilisation sans autorisation préalable est interdite.
 */

namespace App\Tests\Service\Dashboard;

use App\Service\Dashboard\GoogleAnalyticsStats;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;

final class GoogleAnalyticsStatsTest extends TestCase
{
    public function testTestKeysNeverCallGoogle(): void
    {
        $client = new MockHttpClient([]);

        $report = $this->stats($client, GoogleAnalyticsStats::TEST_PROPERTY_ID, 'cle-de-test')->last30Days();

        self::assertSame('demo', $report['status']);
        self::assertSame(0, $client->getRequestsCount());
    }

    public function testReportIsReadAndCached(): void
    {
        $token = new JsonMockResponse(['access_token' => 'jeton']);
        $data = new JsonMockResponse(['rows' => [
            ['dimensionValues' => [['value' => 'previous']], 'metricValues' => [['value' => '8'], ['value' => '9'], ['value' => '20'], ['value' => '30.5']]],
            ['dimensionValues' => [['value' => 'current']], 'metricValues' => [['value' => '10'], ['value' => '12'], ['value' => '40'], ['value' => '61.5']]],
        ]]);
        $client = new MockHttpClient([$token, $data]);
        [$privateKey, $publicKey] = $this->keyPair();
        $stats = $this->stats($client, '123', str_replace("\n", '\n', $privateKey));

        $report = $stats->last30Days();
        $stats->last30Days();

        self::assertSame('ok', $report['status']);
        self::assertSame(['current' => 10.0, 'previous' => 8.0], $report['metrics']['activeUsers']);
        self::assertSame(['current' => 61.5, 'previous' => 30.5], $report['metrics']['averageSessionDuration']);
        self::assertSame(2, $client->getRequestsCount());
        self::assertStringEndsWith('/properties/123:runReport', $data->getRequestUrl());
        self::assertContains('Authorization: Bearer jeton', $data->getRequestOptions()['headers']);

        parse_str($token->getRequestOptions()['body'], $body);
        self::assertIsString($body['assertion']);
        [$header, $claims, $signature] = explode('.', $body['assertion']);
        self::assertSame(1, openssl_verify(
            $header.'.'.$claims,
            (string) base64_decode(strtr($signature, '-_', '+/'), true),
            $publicKey,
            \OPENSSL_ALGO_SHA256,
        ));
    }

    public function testInvalidKeyDoesNotBreakTheDashboard(): void
    {
        $client = new MockHttpClient([]);

        $report = $this->stats($client, '123', 'invalide')->last30Days();

        self::assertSame(['status' => 'error', 'metrics' => []], $report);
    }

    public function testGoogleRefusalDoesNotBreakTheDashboard(): void
    {
        $client = new MockHttpClient([new JsonMockResponse(['error' => 'invalid_grant'], ['http_code' => 400])]);

        $report = $this->stats($client, '123', $this->keyPair()[0])->last30Days();

        self::assertSame('error', $report['status']);
    }

    private function stats(MockHttpClient $client, string $propertyId, string $privateKey): GoogleAnalyticsStats
    {
        return new GoogleAnalyticsStats($client, new ArrayAdapter(), new NullLogger(), $propertyId, 'test@example.com', $privateKey);
    }

    /**
     * @return array{string, string}
     */
    private function keyPair(): array
    {
        // Configuration minimale : sous Windows, PHP ne trouve pas toujours openssl.cnf.
        $config = tempnam(sys_get_temp_dir(), 'ssl');
        self::assertIsString($config);
        file_put_contents($config, "[req]\ndistinguished_name=dn\n[dn]\n");

        try {
            $key = openssl_pkey_new(['private_key_bits' => 2048, 'config' => $config]);
            self::assertNotFalse($key);
            self::assertTrue(openssl_pkey_export($key, $privateKey, null, ['config' => $config]));
            $details = openssl_pkey_get_details($key);
            self::assertIsArray($details);

            return [$privateKey, $details['key']];
        } finally {
            unlink($config);
        }
    }
}
