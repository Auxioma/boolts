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

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class MapboxAddressTranslator
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private string $mapboxToken,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @return array<string, string|null>|null null si Mapbox ne répond pas correctement
     */
    public function translateByMapboxId(
        string $mapboxId,
        string $sessionToken,
        string $locale,
    ): ?array {
        if ('' === mb_trim($mapboxId)) {
            return null;
        }

        try {
            $response = $this->httpClient->request(
                'GET',
                'https://api.mapbox.com/search/searchbox/v1/retrieve/'.urlencode($mapboxId),
                [
                    'query' => [
                        'access_token' => $this->mapboxToken,
                        'session_token' => $sessionToken,
                        'language' => $locale,
                    ],
                    'timeout' => 5,
                    'max_duration' => 10,
                ]
            );

            $statusCode = $response->getStatusCode();
            $content = $response->getContent(false);
        } catch (ExceptionInterface $exception) {
            // Le message de l'exception contient l'URL, donc le token Mapbox : on ne le journalise pas.
            $this->logger->error('Mapbox injoignable.', [
                'type' => $exception::class,
                'locale' => $locale,
            ]);

            return null;
        }

        if ($statusCode < 200 || $statusCode >= 300 || '' === mb_trim($content)) {
            $this->logger->error('Réponse Mapbox inexploitable.', [
                'status' => $statusCode,
                'body' => $content,
                'mapboxId' => $mapboxId,
                'locale' => $locale,
            ]);

            return null;
        }

        $data = json_decode($content, true);

        if (!\is_array($data)) {
            return null;
        }

        $feature = $data['features'][0] ?? null;

        if (!$feature) {
            return null;
        }

        $properties = $feature['properties'] ?? [];
        $context = $properties['context'] ?? [];

        $codeIsoPays = $context['country']['country_code']
            ?? $context['country']['country_code_alpha_3']
            ?? $context['country']['short_code']
            ?? null;

        return [
            'adresse' => $properties['name'] ?? null,
            'fullAddress' => $properties['full_address'] ?? $properties['place_formatted'] ?? null,
            'ville' => $context['place']['name'] ?? $context['locality']['name'] ?? null,
            'pays' => $context['country']['name'] ?? null,
            'codeIsoPays' => null !== $codeIsoPays ? mb_strtoupper(mb_trim((string) $codeIsoPays)) : null,
            'region' => $context['region']['name'] ?? null,
            'district' => $context['district']['name'] ?? null,
            'locality' => $context['locality']['name'] ?? null,
            'neighborhood' => $context['neighborhood']['name'] ?? null,
            'poi' => $context['poi']['name'] ?? null,
        ];
    }
}
