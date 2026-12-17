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

namespace App\Service\Dashboard;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Audience du site sur 30 jours, lue dans l'API Google Analytics Data (GA4)
 * avec un compte de service.
 *
 * Tant que l'identifiant de propriété est celui de test (000000000), Google
 * n'est pas appelé et des chiffres fictifs, signalés comme tels, sont renvoyés.
 *
 * @phpstan-type Metric array{current: float, previous: float}
 * @phpstan-type Report array{status: 'ok'|'demo'|'error', metrics: array<string, Metric>}
 */
final readonly class GoogleAnalyticsStats
{
    public const string TEST_PROPERTY_ID = '000000000';

    private const string TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const string REPORT_URL = 'https://analyticsdata.googleapis.com/v1beta/properties/%s:runReport';
    private const string SCOPE = 'https://www.googleapis.com/auth/analytics.readonly';
    private const array METRICS = ['activeUsers', 'sessions', 'screenPageViews', 'averageSessionDuration'];
    private const int CACHE_TTL = 3600;
    private const int ERROR_CACHE_TTL = 60;

    public function __construct(
        private HttpClientInterface $httpClient,
        private CacheInterface $cache,
        private LoggerInterface $logger,
        #[Autowire(env: 'GOOGLE_ANALYTICS_PROPERTY_ID')]
        private string $propertyId,
        #[Autowire(env: 'GOOGLE_ANALYTICS_CLIENT_EMAIL')]
        private string $clientEmail,
        #[\SensitiveParameter]
        #[Autowire(env: 'GOOGLE_ANALYTICS_PRIVATE_KEY')]
        private string $privateKey,
    ) {
    }

    /**
     * @return Report
     */
    public function last30Days(): array
    {
        if (self::TEST_PROPERTY_ID === $this->propertyId) {
            return ['status' => 'demo', 'metrics' => [
                'activeUsers' => ['current' => 1240.0, 'previous' => 1100.0],
                'sessions' => ['current' => 1860.0, 'previous' => 1720.0],
                'screenPageViews' => ['current' => 7430.0, 'previous' => 7900.0],
                'averageSessionDuration' => ['current' => 154.0, 'previous' => 141.0],
            ]];
        }

        return $this->cache->get(
            'admin_google_analytics_'.hash('xxh128', $this->propertyId.$this->clientEmail),
            function (ItemInterface $item): array {
                try {
                    $item->expiresAfter(self::CACHE_TTL);

                    return ['status' => 'ok', 'metrics' => $this->fetchMetrics()];
                } catch (ExceptionInterface|\RuntimeException $exception) {
                    // L'accueil de l'administration doit rester accessible si Google ne répond pas.
                    $this->logger->error('Google Analytics : lecture impossible.', ['exception' => $exception]);
                    $item->expiresAfter(self::ERROR_CACHE_TTL);

                    return ['status' => 'error', 'metrics' => []];
                }
            },
        );
    }

    /**
     * @return array<string, Metric>
     */
    private function fetchMetrics(): array
    {
        $report = $this->httpClient->request('POST', \sprintf(self::REPORT_URL, rawurlencode($this->propertyId)), [
            'auth_bearer' => $this->fetchAccessToken(),
            'timeout' => 5,
            'max_duration' => 10,
            'json' => [
                'dateRanges' => [
                    ['name' => 'current', 'startDate' => '30daysAgo', 'endDate' => 'yesterday'],
                    ['name' => 'previous', 'startDate' => '60daysAgo', 'endDate' => '31daysAgo'],
                ],
                'metrics' => array_map(static fn (string $name): array => ['name' => $name], self::METRICS),
            ],
        ])->toArray();

        $metrics = array_fill_keys(self::METRICS, ['current' => 0.0, 'previous' => 0.0]);

        // Google ajoute une dimension « dateRange » et omet les périodes sans donnée.
        foreach ($report['rows'] ?? [] as $row) {
            $period = 'previous' === ($row['dimensionValues'][0]['value'] ?? null) ? 'previous' : 'current';

            foreach (self::METRICS as $index => $name) {
                $metrics[$name][$period] = (float) ($row['metricValues'][$index]['value'] ?? 0);
            }
        }

        return $metrics;
    }

    private function fetchAccessToken(): string
    {
        $now = time();
        $unsigned = self::base64Url(['alg' => 'RS256', 'typ' => 'JWT']).'.'.self::base64Url([
            'iss' => $this->clientEmail,
            'scope' => self::SCOPE,
            'aud' => self::TOKEN_URL,
            'iat' => $now,
            'exp' => $now + 3600,
        ]);

        // Dans un fichier .env, les retours à la ligne de la clé sont écrits « \n ».
        $key = openssl_pkey_get_private(str_replace('\n', "\n", $this->privateKey));

        if (false === $key || !openssl_sign($unsigned, $signature, $key, \OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('GOOGLE_ANALYTICS_PRIVATE_KEY est invalide.');
        }

        $response = $this->httpClient->request('POST', self::TOKEN_URL, [
            'timeout' => 5,
            'max_duration' => 10,
            'body' => [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $unsigned.'.'.self::encode($signature),
            ],
        ])->toArray();

        return (string) ($response['access_token'] ?? throw new \RuntimeException('Google n’a renvoyé aucun jeton d’accès.'));
    }

    /**
     * @param array<string, int|string> $data
     */
    private static function base64Url(array $data): string
    {
        return self::encode(json_encode($data, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES));
    }

    private static function encode(string $data): string
    {
        return mb_rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
