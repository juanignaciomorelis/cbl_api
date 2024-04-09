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
                    "value" => '+' . ltrim($user->Telefono, '+'),
                ],
                [
                    "property" => "pais",
                    "value" => $user->Pais,
                ],
                [
                    "property" => "cuenta_verificada",
                    "value" => false
                ],
                [
                    "property" => "fecharegistroadmin", 
                    "value" => strtotime(date("Y-m-d 00:00:00") . " UTC") * 1000
                ]
            ]
        ];

        try {
            $response = Http::withHeaders($this->headers)->post($endpoint, $body);
            $responseCode = $response->status();

            if ($responseCode != 200) {
                if ($responseCode == 409) {
                    $this->updateAccountData($user, $origen);
                } else {
                    Bugsnag::notifyException( 
                        new RuntimeException('[Register][HubSpot] Error ' . $responseCode . ' notify user registration. User: ' . $user->Email) 
                    );
                }
            }
        } catch (\Exception  $e) {
            Bugsnag::notifyException(
                new RuntimeException('[Register][HubSpot] Request fails ' . $responseCode . ' User: ' . $user->Email . 'Error message: ' . $e->getMessage())
            );
            $response = false;
        }

        return $response;
    }


    public function accountVerifiedNotification(string $email): void
    {
        $accountData = $this->getAccountData($email);

        if($accountData) {
            $hubSpotContactId = $accountData["vid"];
            $endpoint = $this->baseUrl . '/contacts/v1/contact/vid/' . $hubSpotContactId . '/profile';

            $body = 
                [
                    "properties" => [
                    [
                        "property" => "cuenta_verificada",
                        "value" => true,
                    ]
                ]
            ];

            try {
                $response = Http::withHeaders($this->headers)->post($endpoint, $body);
                $responseCode = $response->status();

                if(!in_array($responseCode, [200,201,204])) {
                    Bugsnag::notifyException( 
                        new RuntimeException('[Register][Email Validation][HubSpot] Error ' . $responseCode . ' notify user registration. User: ' . $email) 
                    );
                }
            } catch (\Exception  $e) {
                Bugsnag::notifyException(
                    new RuntimeException('[Register][Email Validation][HubSpot] Request fails ' . $responseCode . ' User: ' . $email . 'Error message: ' . $e->getMessage())
                );
            }
            
        } else {
            Bugsnag::notifyException(
                new RuntimeException('[Register][Email Validation][HubSpot] No user ' . $email)
            );
        }
    }

    public function setFechaRegistroAdmin(int $contactId)
    {
        $endpoint = $this->baseUrl . '/crm/v3/objects/contacts/' . $contactId;

        $body = ["properties" => ["fecharegistroadmin" => date('Y-m-d')] ];

        try {
            $response = Http::withHeaders($this->headers)->patch($endpoint, $body);
            $responseCode = $response->status();

            if(!in_array($responseCode,[204,201,200])) {
                Bugsnag::notifyException( 
                    new RuntimeException('[Register][HubSpot] Error ' . $responseCode . ' set FechaRegistroAdmin. User: ' . $contactId) 
                );
            }
        } catch (\Exception  $e) {
            Bugsnag::notifyException(
                new RuntimeException('[Register][HubSpot] Request fails ' . $responseCode . ' set FechaRegistroAdmin. User: ' . $contactId . 'Error message: ' . $e->getMessage())
            );
            $response = false;
        }

        return $response;
    }
    

    public function getAccountData(string $email)
    {
        $endpoint = $this->baseUrl . '/contacts/v1/contact/email/' . $email . '/profile';

        try {
            $response = Http::withHeaders($this->headers)->get($endpoint);
            $responseCode = $response->status();
            $response = json_decode($response->body(), 1);
            
            if(!in_array($responseCode,[204,201,200])){
                Bugsnag::notifyException( 
                    new RuntimeException('[Register][Email Validation][HubSpot] Error ' . $responseCode . ' on validate User: ' . $email) 
                );
            }
        } catch (\Exception  $e) {
            Bugsnag::notifyException(
                new RuntimeException('[Register][Email Validation][HubSpot] Reqquest fails ' . $responseCode . ' User: ' . $email . 'Error message: ' . $e->getMessage())
            );
            $response = false;
        }

        return $response;
    }

    public function updateAccountData($user, $origen): void
    {
        $accountData = $this->getAccountData($user->Email);

        if ($accountData) {
            $hubSpotContactId = $accountData["vid"];
            $endpoint = $this->baseUrl . '/crm/v3/objects/contacts/' . $hubSpotContactId;

            $body = [
                "properties" => [
                  "email" => (string) $user->Email,
                  "firstname" => (string) $user->RazonSocial,
                  "origen" => (string) $origen,
                  "phone" => '+' . ltrim((string) $user->Telefono, '+'),
                  "pais" => (string) $user->Pais,
                  "cuenta_verificada" => (boolean) false,
                  "fecharegistroadmin" => date('Y-m-d')
                ]
            ];

            try {
                $response = Http::withHeaders($this->headers)->patch($endpoint, $body);
                $responseCode = $response->status();

                if(!in_array($responseCode, [200,201,204])) {
                    Bugsnag::notifyException( 
                        new RuntimeException('[Register][HubSpot] Error ' . $responseCode . ' notify user registration. User: ' . $user->email) 
                    );
                }
            } catch (\Exception  $e) {
                Bugsnag::notifyException(
                    new RuntimeException('[Register][HubSpot] Request fails ' . $responseCode . ' User: ' . $user->email . 'Error message: ' . $e->getMessage())
                );
            }
            
        } else {
            Bugsnag::notifyException(
                new RuntimeException('[Register][HubSpot] No user ' . $user->email)
            );
        }
    }
    

}
