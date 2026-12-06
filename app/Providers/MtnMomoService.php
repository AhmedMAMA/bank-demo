<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MtnMomoService
{
    private function baseUrl(): string
    {
        $url = rtrim((string) config('services.mtn.base_url'), '/');

        // Cette intégration est volontairement limitée au sandbox.
        if ($url !== 'https://sandbox.momodeveloper.mtn.com') {
            throw new RuntimeException(
                'Cette intégration accepte uniquement le sandbox MTN.'
            );
        }

        return $url;
    }

    public function accessToken(): string
    {
        // Une nouvelle clé de configuration produit un nouveau cache.
        $cacheKey = 'mtn-sandbox-token-' . hash('sha256', implode('|', [
            config('services.mtn.api_user'),
            config('services.mtn.api_key'),
            config('services.mtn.subscription_key'),
        ]));

        return Cache::remember($cacheKey, 3000, function () {
            $response = Http::timeout(30)
                ->withBasicAuth(
                    config('services.mtn.api_user'),
                    config('services.mtn.api_key')
                )
                ->withHeaders([
                    'Ocp-Apim-Subscription-Key' =>
                        config('services.mtn.subscription_key'),
                ])
                ->withBody('', 'application/json')
                ->post($this->baseUrl() . '/collection/token/');

            $token = $response->json('access_token');

            if (! $response->successful() || ! is_string($token)) {
                throw new RuntimeException(
                    'Impossible de s’authentifier auprès de MTN.'
                );
            }

            return $token;
        });
    }

    public function requestToPay(
        string $token,
        string $reference,
        string $phone
    ): void {
        $response = Http::timeout(30)
            ->withToken($token)
            ->withHeaders([
                'Ocp-Apim-Subscription-Key' =>
                    config('services.mtn.subscription_key'),

                'X-Target-Environment' => 'sandbox',
                'X-Reference-Id' => $reference,
            ])
            ->post($this->baseUrl() . '/collection/v1_0/requesttopay', [
                'amount' => '100',
                'currency' => 'EUR',

                // Référence interne également retournée dans le statut.
                'externalId' => $reference,

                'payer' => [
                    'partyIdType' => 'MSISDN',
                    'partyId' => $phone,
                ],

                'payerMessage' => 'Simulation Bank Beta',
                'payeeNote' => 'Test sans argent reel',
            ]);

        if ($response->status() !== 202) {
            throw new RuntimeException(
                'Demande non confirmée. Consultez son statut avant toute nouvelle tentative.'
            );
        }
    }

    public function paymentStatus(string $reference): ?array
    {
        $response = Http::timeout(20)
            ->withToken($this->accessToken())
            ->withHeaders([
                'Ocp-Apim-Subscription-Key' =>
                    config('services.mtn.subscription_key'),

                'X-Target-Environment' => 'sandbox',
            ])
            ->get(
                $this->baseUrl()
                . '/collection/v1_0/requesttopay/'
                . $reference
            );

        // Une demande récemment envoyée peut ne pas être retrouvée.
        // Ce résultat ne permet pas de conclure à un échec.
        if ($response->status() === 404) {
            return null;
        }

        if (! $response->successful()) {
            throw new RuntimeException(
                'Le statut MTN est temporairement indisponible.'
            );
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new RuntimeException('Réponse MTN invalide.');
        }

        return $data;
    }
}
