<?php

namespace App\Services;

use App\Models\Payments;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MtnMomoService
{
    public function assertConfigured(): void
    {
        $url = rtrim((string) config('mtn.base_url'), '/');
        if (! config('mtn.enabled') || config('mtn.target_environment') !== 'sandbox'
            || config('mtn.currency') !== 'EUR'
            || $url !== 'https://sandbox.momodeveloper.mtn.com') {
            throw new RuntimeException('Cette version accepte uniquement MTN sandbox. Vérifiez config/mtn.php et le .env.');
        }
        foreach (['subscription_key', 'api_user', 'api_key'] as $key) {
            if (! filled(config("mtn.$key"))) {
                throw new RuntimeException('Configuration MTN incomplète.');
            }
        }
    }

    private function url(string $path): string
    {
        $this->assertConfigured();
        return rtrim(config('mtn.base_url'), '/') . $path;
    }

    private function headers(): array
    {
        return [
            'Ocp-Apim-Subscription-Key' => config('mtn.subscription_key'),
            'X-Target-Environment' => config('mtn.target_environment'),
        ];
    }

    public function accessToken(): string
    {
        $this->assertConfigured();
        $key = 'mtn-demo-token-' . hash('sha256', json_encode(config('mtn')));
        if ($token = Cache::get($key)) return $token;

        $response = Http::connectTimeout(10)->timeout(25)
            ->withOptions(['allow_redirects' => false])
            ->withBasicAuth(config('mtn.api_user'), config('mtn.api_key'))
            ->withHeaders($this->headers())->withBody('', 'application/json')
            ->post($this->url('/collection/token/'));
        $token = $response->json('access_token');
        if (! $response->successful() || ! is_string($token) || $token === '') {
            throw new RuntimeException('Authentification MTN indisponible.');
        }
        $ttl = max(1, (int) $response->json('expires_in', 60) - 60);
        Cache::put($key, $token, $ttl);
        return $token;
    }

    public function requestToPay(Payments $payment, string $phone, string $token): void
    {
        if (! $payment->is_simulated) {
            throw new RuntimeException('Le sandbox ne doit pas traiter de paiement réel.');
        }
        // Aucun retry du POST : un timeout peut cacher un débit déjà engagé.
        $response = Http::connectTimeout(10)->timeout(30)
            ->withOptions(['allow_redirects' => false])->withToken($token)
            ->withHeaders($this->headers() + ['X-Reference-Id' => $payment->reference])
            ->post($this->url('/collection/v1_0/requesttopay'), [
                'amount' => (string) (int) $payment->provider_amount,
                'currency' => $payment->provider_currency,
                'externalId' => $payment->reference,
                'payer' => ['partyIdType' => 'MSISDN', 'partyId' => $phone],
                'payerMessage' => 'Simulation commande',
                'payeeNote' => 'Test sans argent reel',
            ]);
        if ($response->status() !== 202) {
            throw new RuntimeException('Envoi non confirmé : le suivi garde la même référence.');
        }
    }

    public function status(string $reference): ?array
    {
        $response = Http::connectTimeout(10)->timeout(20)
            ->withOptions(['allow_redirects' => false])->withToken($this->accessToken())
            ->withHeaders($this->headers())
            ->get($this->url('/collection/v1_0/requesttopay/' . $reference));
        // Ne pas déclarer un échec ni libérer le stock sur une réponse ambiguë.
        if ($response->status() === 404) return null;
        if (! $response->successful() || ! is_array($response->json())) {
            throw new RuntimeException('Statut MTN temporairement indisponible.');
        }
        return $response->json();
    }
}
