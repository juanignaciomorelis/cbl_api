<?php

namespace App\Http\Services;

use Illuminate\Support\Facades\Http;
use Bugsnag\BugsnagLaravel\Facades\Bugsnag;
use RuntimeException;


class HubSpotApi
{
    private string $baseUrl;
    private array $headers;
    private string $token;

    public function __construct()
    {
        $this->baseUrl = 'https://api.hubapi.com';
        $this->token = $_ENV['HUBSPOT_TOKEN'];
        $this->headers = [
            "Content-Type" => "application/json", 
            "Authorization" => "Bearer " . $this->token
        ];
    }


    public function sendRegisterNotification($user, $origen)
    {
        $endpoint = $this->baseUrl . '/contacts/v1/contact';
        $body = [
            "properties" => [
                [
                    "property" => "email",
                    "value" => $user->Email,
                ],
                [
                    "property" => "firstname",
                    "value" => $user->RazonSocial,
                ],
                [
                    "property" => "origen",
                    "value" => $origen,
                ],
                [
                    "property" => "phone",
                    "value" => $user->Telefono,
                ],
                [
                    "property" => "pais",
                    "value" => $user->Pais,
                ],
                [
                    "property" => "cuenta_verificada",
                    "value" => false
                ]
            ]
        ];

        try {
            $response = Http::withHeaders($this->headers)->post($endpoint, $body);
            $responseCode = $response->status();

            if($responseCode != 200) {
                Bugsnag::notifyException( 
                    new RuntimeException('[Register][HubSpot] Error ' . $responseCode . ' notify user registration. User: ' . $user->Email) 
                );
            }
        } catch (\Exception  $e) {
            Bugsnag::notifyException(
                new RuntimeException('[Register][HubSpot] Reqquest fails ' . $responseCode . ' User: ' . $user->Email . 'Error message: ' . $e->getMessage())
            );
            $response = false;
        }

        return $response;
    }
    

}
