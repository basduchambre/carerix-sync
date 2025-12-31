<?php

namespace Pluck\CarerixSync\Api;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\GuzzleException;
use Pluck\CarerixSync\Admin\Settings;

class Client {
    private GuzzleClient $httpClient;
    private Settings $settings;
    private ?string $accessToken = null;
    private ?int $tokenExpiresAt = null;
    
    private const GRAPHQL_ENDPOINT = 'https://api.carerix.io/graphql/v1/graphql';
    private const USER_AGENT = 'CarerixSync-WordPress-Plugin/1.0.0';

    public function __construct(Settings $settings) {
        $this->settings = $settings;
        $this->httpClient = new GuzzleClient([
            'timeout' => 30,
            'http_errors' => true,
        ]);
    }

    /**
     * Get an access token using OAuth 2.0 client credentials flow
     *
     * @return string|null Access token or null on failure
     * @throws \Exception
     */
    public function getAccessToken(): ?string {
        // Return cached token if still valid
        if ($this->accessToken && $this->tokenExpiresAt && time() < $this->tokenExpiresAt) {
            return $this->accessToken;
        }

        $settings = $this->settings->get_settings();
        
        if (empty($settings['token_url']) || empty($settings['client_id']) || empty($settings['client_secret'])) {
            throw new \Exception(__('Missing API credentials. Please configure Token URL, Client ID, and Client Secret.', 'carerix-sync'));
        }

        $scope = $settings['scope'] ?? 'urn:cx/cx5Wrapper:data:manage';

        // Try Basic Authentication first (common for Keycloak/OAuth2 servers)
        $auth = base64_encode($settings['client_id'] . ':' . $settings['client_secret']);
        
        try {
            $response = $this->httpClient->post($settings['token_url'], [
                'form_params' => [
                    'grant_type' => 'client_credentials',
                    'scope' => $scope,
                ],
                'headers' => [
                    'User-Agent' => self::USER_AGENT,
                    'Authorization' => 'Basic ' . $auth,
                    'Content-Type' => 'application/x-www-form-urlencoded',
                ],
            ]);

            $body = $response->getBody()->getContents();
            $data = json_decode($body, true);

            if (!isset($data['access_token'])) {
                throw new \Exception(__('Failed to obtain access token. Response: ', 'carerix-sync') . $body);
            }

            $this->accessToken = $data['access_token'];
            
            // Cache token expiration (default to 3600 seconds if not provided)
            $expiresIn = $data['expires_in'] ?? 3600;
            $this->tokenExpiresAt = time() + $expiresIn - 60; // Subtract 60 seconds for safety

            return $this->accessToken;
        } catch (GuzzleException $e) {
            // If Basic Auth fails with 401, try form_params method as fallback
            if ($e->hasResponse() && $e->getResponse()->getStatusCode() === 401) {
                try {
                    $response = $this->httpClient->post($settings['token_url'], [
                        'form_params' => [
                            'grant_type' => 'client_credentials',
                            'client_id' => $settings['client_id'],
                            'client_secret' => $settings['client_secret'],
                            'scope' => $scope,
                        ],
                        'headers' => [
                            'User-Agent' => self::USER_AGENT,
                            'Content-Type' => 'application/x-www-form-urlencoded',
                        ],
                    ]);

                    $body = $response->getBody()->getContents();
                    $data = json_decode($body, true);

                    if (!isset($data['access_token'])) {
                        throw new \Exception(__('Failed to obtain access token. Response: ', 'carerix-sync') . $body);
                    }

                    $this->accessToken = $data['access_token'];
                    
                    $expiresIn = $data['expires_in'] ?? 3600;
                    $this->tokenExpiresAt = time() + $expiresIn - 60;

                    return $this->accessToken;
                } catch (GuzzleException $fallbackException) {
                    // Use the fallback exception for error details
                    $e = $fallbackException;
                }
            }
            
            // Get the response body if available for better error messages
            $errorMessage = $e->getMessage();
            if ($e->hasResponse()) {
                try {
                    $responseBody = $e->getResponse()->getBody()->getContents();
                    $errorData = json_decode($responseBody, true);
                    if ($errorData && isset($errorData['error_description'])) {
                        $errorMessage = $errorData['error_description'];
                    } elseif ($errorData && isset($errorData['error'])) {
                        $errorMessage = $errorData['error'];
                        if (isset($errorData['error_description'])) {
                            $errorMessage .= ': ' . $errorData['error_description'];
                        }
                    } else {
                        $errorMessage .= ' Response: ' . $responseBody;
                    }
                } catch (\Exception $responseException) {
                    // If we can't read the response, use the original message
                }
            }
            
            throw new \Exception(
                sprintf(
                    __('Failed to authenticate with Carerix API: %s', 'carerix-sync'),
                    $errorMessage
                )
            );
        }
    }

    /**
     * Execute a GraphQL query
     *
     * @param string $query GraphQL query string
     * @param array $variables Optional query variables
     * @return array Response data
     * @throws \Exception
     */
    public function query(string $query, array $variables = []): array {
        $accessToken = $this->getAccessToken();

        if (!$accessToken) {
            throw new \Exception(__('Unable to obtain access token.', 'carerix-sync'));
        }

        try {
            // Build the request payload
            $payload = [
                'query' => $query,
            ];
            
            // Only include variables if provided and not empty, and ensure it's an object
            if (!empty($variables)) {
                $payload['variables'] = $variables;
            }
            
            $response = $this->httpClient->post(self::GRAPHQL_ENDPOINT, [
                'json' => $payload,
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken,
                    'Content-Type' => 'application/json',
                    'User-Agent' => self::USER_AGENT,
                ],
            ]);

            $body = $response->getBody()->getContents();
            $data = json_decode($body, true);

            if (isset($data['errors'])) {
                $errorMessages = array_map(function($error) {
                    return $error['message'] ?? 'Unknown error';
                }, $data['errors']);
                throw new \Exception(__('GraphQL errors: ', 'carerix-sync') . implode(', ', $errorMessages));
            }

            return $data;
        } catch (GuzzleException $e) {
            // Get the response body if available for better error messages
            $errorMessage = $e->getMessage();
            if ($e->hasResponse()) {
                try {
                    $responseBody = $e->getResponse()->getBody()->getContents();
                    $errorData = json_decode($responseBody, true);
                    if ($errorData && isset($errorData['errors']) && is_array($errorData['errors'])) {
                        $errorMessages = array_map(function($error) {
                            return $error['message'] ?? 'Unknown error';
                        }, $errorData['errors']);
                        $errorMessage = implode(', ', $errorMessages);
                    } else {
                        $errorMessage .= ' Response: ' . $responseBody;
                    }
                } catch (\Exception $responseException) {
                    // If we can't read the response, use the original message
                }
            }
            
            throw new \Exception(
                sprintf(
                    __('Failed to execute GraphQL query: %s', 'carerix-sync'),
                    $errorMessage
                )
            );
        }
    }

    /**
     * Test the connection to Carerix API
     *
     * @return array Test result with success status and message
     */
    public function testConnection(): array {
        try {
            // First, try to get an access token
            $accessToken = $this->getAccessToken();
            
            if (!$accessToken) {
                return [
                    'success' => false,
                    'message' => __('Failed to obtain access token.', 'carerix-sync'),
                ];
            }

            // Then, try a simple GraphQL query to test the connection
            $query = <<<'GRAPHQL'
query {
  __schema {
    queryType {
      name
    }
  }
}
GRAPHQL;

            $response = $this->query($query);

            return [
                'success' => true,
                'message' => __('Connection successful! You can now sync data from Carerix.', 'carerix-sync'),
                'data' => $response,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }
}

