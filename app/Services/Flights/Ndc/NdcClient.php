<?php

namespace App\Services\Flights\Ndc;

use App\Models\FlightApiCall;
use App\Models\FlightBooking;
use App\Services\Flights\Contracts\FlightProviderInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class NdcClient implements FlightProviderInterface
{
    /** endpoints نتيجتها كبيرة جداً، فبنسجّل الـ metadata بس من غير الـ response. */
    private const SKIP_RESPONSE_LOG = ['GetAvailableOffers'];

    public function getAvailableOffers(array $payload): array
    {
        return $this->call('GetAvailableOffers', $payload);
    }

    public function fareConfirmOffer(string $offerId, ?FlightBooking $booking = null): array
    {
        return $this->call('FareConfirmOffer', ['offerId' => $offerId], $booking);
    }

    public function getOfferAvailableBundles(string $offerId, ?FlightBooking $booking = null): array
    {
        return $this->call('GetOfferAvailableBundles', ['OfferId' => $offerId], $booking);
    }

    public function addPassengersDetails(string $offerId, array $passengers, ?FlightBooking $booking = null): array
    {
        return $this->call('AddPassengersDetails', [
            'OfferId' => $offerId,
            'Passengers' => $passengers,
        ], $booking);
    }

    public function bookAndPay(string $offerId, array $selectedBundles, ?FlightBooking $booking = null): array
    {
        return $this->call('BookAndPay', [
            'offerId' => $offerId,
            'selectedBundles' => array_values($selectedBundles),
        ], $booking);
    }

    public function hold(string $offerId, array $selectedBundles, ?FlightBooking $booking = null): array
    {
        return $this->call('Hold', [
            'OfferId' => $offerId,
            'selectedBundles' => array_values($selectedBundles),
        ], $booking);
    }

    public function retrieve(array $criteria, ?FlightBooking $booking = null): array
    {
        return $this->call('Retrieve', $criteria, $booking);
    }

    public function void(string $ndcBookingReference, ?FlightBooking $booking = null): array
    {
        return $this->call('Void', ['ndcBookingReference' => $ndcBookingReference], $booking);
    }

    public function agencyBalance(): array
    {
        return $this->call('AgencyBalance', []);
    }

    /**
     * @throws NdcException
     */
    protected function call(string $endpoint, array $payload, ?FlightBooking $booking = null): array
    {
        $baseUrl = rtrim((string) config('services.ndc.base_url'), '/');
        $apiKey = (string) config('services.ndc.api_key');

        if ($baseUrl === '' || $apiKey === '') {
            throw new NdcException('NDC غير مُعدّ: NDC_BASE_URL أو NDC_API_KEY ناقص.', $endpoint);
        }

        $path = ltrim((string) config("services.ndc.paths.{$endpoint}", $endpoint), '/');
        $url = "{$baseUrl}/{$path}";
        $correlationId = (string) Str::uuid();

        $startedAt = microtime(true);
        $status = null;
        $body = null;
        $error = null;

        try {
            $request = Http::withHeaders([
                'Ocp-Apim-Subscription-Key' => $apiKey,
                'X-Correlation-Id' => $correlationId,
            ])->acceptJson()->asJson()->timeout((int) config('services.ndc.timeout', 30));

            // AgencyBalance بدون body، وباقي الـ endpoints POST بـ JSON
            $response = $endpoint === 'AgencyBalance'
                ? $request->post($url)
                : $request->post($url, $payload);

            $status = $response->status();
            $body = $response->json();
            $correlationId = $response->header('X-Correlation-Id') ?: ($body['correlationId'] ?? $correlationId);

            if ($response->failed()) {
                $error = $this->extractMessage($body) ?? "NDC {$endpoint} رجّع HTTP {$status}";
                throw new NdcException($error, $endpoint, $status, is_array($body) ? $body : null, $correlationId);
            }

            return is_array($body) ? $body : [];
        } catch (ConnectionException $e) {
            $error = 'تعذّر الاتصال بمزوّد الطيران: ' . $e->getMessage();
            throw new NdcException($error, $endpoint, null, null, $correlationId);
        } finally {
            $this->logCall(
                endpoint: $endpoint,
                booking: $booking,
                status: $status,
                correlationId: $correlationId,
                durationMs: (int) round((microtime(true) - $startedAt) * 1000),
                payload: $payload,
                body: $body,
                error: $error,
            );
        }
    }

    private function extractMessage(mixed $body): ?string
    {
        if (! is_array($body)) {
            return null;
        }

        $message = $body['message'] ?? $body['title'] ?? $body['error'] ?? null;

        return is_string($message) ? Str::limit($message, 480, '') : null;
    }

    /** فشل التسجيل ما يوقّفش الحجز أبداً. */
    private function logCall(
        string $endpoint,
        ?FlightBooking $booking,
        ?int $status,
        ?string $correlationId,
        int $durationMs,
        array $payload,
        mixed $body,
        ?string $error,
    ): void {
        try {
            FlightApiCall::create([
                'flight_booking_id' => $booking?->id,
                'endpoint' => $endpoint,
                'environment' => (string) config('services.ndc.environment', 'sandbox'),
                'http_status' => $status,
                'correlation_id' => $correlationId ? Str::limit($correlationId, 64, '') : null,
                'ndc_booking_reference' => $booking?->ndc_booking_reference
                    ?? (is_array($body) ? ($body['ndcBookingReference'] ?? null) : null),
                'duration_ms' => $durationMs,
                'request_payload' => PayloadRedactor::redact($payload),
                'response_payload' => in_array($endpoint, self::SKIP_RESPONSE_LOG, true)
                    ? null
                    : PayloadRedactor::redact(is_array($body) ? $body : null),
                'error_message' => $error ? Str::limit($error, 490, '') : null,
            ]);
        } catch (Throwable $e) {
            Log::warning('NDC api-call logging failed: ' . $e->getMessage());
        }
    }
}