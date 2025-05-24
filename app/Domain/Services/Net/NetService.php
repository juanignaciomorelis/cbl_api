<?php

namespace App\Domain\Services\Net;

use App\Exceptions\ContabiliumException;
use App\Models\Usuario;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NetService
{
    private const CACHE_EXPIRATION_MINUTES = 55;

    /**
     * Creates and returns an HTTP client instance with a base URL,
     * timeout configuration, and SSL verification disabled.
     *
     * @return PendingRequest
     */
    public static function httpClient(): PendingRequest
    {
        return Http::baseUrl(config('general.net.base_uri'))
            ->timeout((int)config('general.net.timeout'))
            ->withoutVerifying();
    }

    /**
     * Retrieves and caches the access token for the authenticated user from the .NET service.
     * Throws an exception if the user is not authenticated or if the .NET service request fails.
     *
     * @return string The access token fetched from the .NET service.
     * @throws ContabiliumException
     */
    public static function fetchAndCacheUserToken(): string
    {
        $authenticatedUser = JWTAuth::user();

        if (!$authenticatedUser) {
            throw new ContabiliumException('UNAUTHORIZED', 'User not authenticated.');
        }

        $cacheKey = 'net_service_access_token_user_' . JWTAuth::country() . '_' . $authenticatedUser->userId;
        $tokenData = self::fetchTokenFromNetService($authenticatedUser);
        $cacheDuration = 28800;
        return Cache::remember($cacheKey, now()->addSeconds($cacheDuration), function () use ($authenticatedUser, $tokenData) {
            return $tokenData['access_token'];
        });
    }

    /**
     * Makes a request to the .NET service to fetch an access token for the given user.
     *
     * @param Usuario $authenticatedUser
     * @return array The access token.
     * @throws ContabiliumException
     */
    private static function fetchTokenFromNetService(Usuario $authenticatedUser): array
    {
        $response = self::httpClient()->asForm()->post('token', [
            'grant_type' => 'client_credentials',
            'client_id' => $authenticatedUser->Email,
            'client_secret' => $authenticatedUser->ApiKey,
        ]);

        if ($response->failed()) {
            Log::error("Error connecting to .NET service: " . $response->body());
            throw new ContabiliumException('INTERNAL_CODE_ERROR', "Error connecting to .NET service: " . $response->body());
        }

        return [
            'access_token' => $response->json('access_token'),
            'expires_in' => $response->json('expires_in')
        ];
    }
}
