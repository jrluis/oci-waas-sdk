<?php

namespace Jrluis\OCI\WAAS;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Hitrov\OCI\Signer;

class WAASClient
{
    protected string $endpoint;
    protected string $region;
    protected string $tenancyId;
    protected string $userId;
    protected string $fingerprint;
    protected string $privateKey;
    protected string $passphrase;

    public function __construct(array $config)
    {
        $region = $config['region'] ?? 'us-ashburn-1';
        $this->endpoint = $config['endpoint'] ?? "https://waas.{$region}.oci.oraclecloud.com";
        $this->region = $region;
        $this->tenancyId = $config['tenancy_id'];
        $this->userId = $config['user_id'];
        $this->fingerprint = $config['fingerprint'];
        $this->privateKey = $config['private_key'];
        $this->passphrase = $config['passphrase'] ?? '';
    }

    /**
     * Create a new HTTP client instance
     */
    protected function createClient(): Client
    {
        return new Client([
            'base_uri' => $this->endpoint,
            'timeout' => 30,
            'headers' => [
                'user-agent' => 'Jrluis/OCI-WAAS-SDK/1.0',
                'content-type' => 'application/json',
                'accept' => 'application/json',
            ],
        ]);
    }

    /**
     * Generate authentication headers for Oracle Cloud WAAS API using Hitrov signer
     */
    protected function generateAuthHeaders(string $method, string $path, string $body = ''): array
    {
        try {
            $signer = new Signer();
            $keyProvider = new PrivateKeyProvider(
                $this->privateKey,
                $this->tenancyId,
                $this->userId,
                $this->fingerprint
            );
            $signer->setKeyProvider($keyProvider);

            $url = $this->endpoint . $path;
            $headers = $signer->getHeaders($url, $method, $body);

            // Convert array of header strings to associative array
            $headerArray = [];
            foreach ($headers as $header) {
                if (strpos($header, ':') !== false) {
                    [$key, $value] = explode(':', $header, 2);
                    $headerArray[trim($key)] = trim($value);
                }
            }


            return $headerArray;
        } catch (\Exception $e) {
            error_log("Failed to generate auth headers: " . $e->getMessage());
            throw new \RuntimeException('Failed to generate authentication headers: ' . $e->getMessage());
        }
    }

    /**
     * Change Address List Compartment
     *
     * Uses OCI WAAS API "ChangeAddressListCompartment" endpoint.
     * Reference: https://docs.oracle.com/en-us/iaas/api/#/en/waas/20181116/AddressList/ChangeAddressListCompartment
     *
     * @param string $addressListId The OCID of the Address List
     * @param array $changeAddressListCompartmentDetails Request body payload (expects 'compartmentId')
     * @param array $extraHeaders Optional associative headers (e.g., 'if-match', 'opc-request-id', 'opc-retry-token')
     * @return array Decoded JSON response
     */
    public function changeAddressListCompartment(string $addressListId, array $changeAddressListCompartmentDetails, array $extraHeaders = []): array
    {
        $client = $this->createClient();

        $path = '/20181116/addressLists/' . $addressListId . '/actions/changeCompartment';
        $body = json_encode($changeAddressListCompartmentDetails);

        if ($body === false) {
            throw new \InvalidArgumentException('Failed to encode request body to JSON.');
        }

        $headers = $this->generateAuthHeaders('POST', $path, $body);

        foreach ($extraHeaders as $key => $value) {
            $headers[$key] = $value;
        }

        try {
            $response = $client->request('POST', $path, [
                'headers' => $headers,
                'body' => $body,
            ]);

            $responseBody = (string) $response->getBody();
            if ($responseBody === '') {
                return [];
            }

            $data = json_decode($responseBody, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \RuntimeException('Failed to decode response JSON: ' . json_last_error_msg());
            }

            return $data ?? [];
        } catch (RequestException $e) {
            $message = $e->getResponse() ? (string) $e->getResponse()->getBody() : $e->getMessage();
            throw new \RuntimeException('Failed to change address list compartment: ' . $message, $e->getCode(), $e);
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to change address list compartment: ' . $e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * Get the current configuration (without sensitive data)
     */
    public function getConfig(): array
    {
        return [
            'endpoint' => $this->endpoint,
            'region' => $this->region,
            'tenancy_id' => $this->tenancyId,
            'user_id' => $this->userId,
            'fingerprint' => $this->fingerprint,
            'has_private_key' => !empty($this->privateKey),
            'has_passphrase' => !empty($this->passphrase),
        ];
    }

    /**
     * Check if the client is properly configured
     */
    public function isConfigured(): bool
    {
        return !empty($this->tenancyId) &&
               !empty($this->userId) &&
               !empty($this->fingerprint) &&
               !empty($this->privateKey);
    }

    /**
     * List Address Lists
     *
     * Uses OCI WAAS API "ListAddressLists" endpoint.
     * Reference: https://docs.oracle.com/en-us/iaas/api/#/en/waas/20181116/AddressList/ListAddressLists
     *
     * Accepts query parameters supported by the API (e.g., compartmentId, displayName, id, limit, page,
     * lifecycleState, sortBy, sortOrder). Any provided params will be passed through.
     *
     * @param array $queryParams Optional query params to filter/sort results
     * @param array $extraHeaders Optional associative headers (e.g., 'opc-request-id')
     * @return array Decoded JSON response
     */
    public function listAddressLists(array $queryParams = [], array $extraHeaders = []): array
    {
        $client = $this->createClient();

        $basePath = '/20181116/addressLists';
        $queryString = http_build_query($queryParams);
        $pathWithQuery = $queryString ? ($basePath . '?' . $queryString) : $basePath;

        $headers = $this->generateAuthHeaders('GET', $pathWithQuery);

        foreach ($extraHeaders as $key => $value) {
            $headers[$key] = $value;
        }

        try {
            $response = $client->request('GET', $pathWithQuery, [
                'headers' => $headers,
            ]);

            $responseBody = (string) $response->getBody();
            $data = json_decode($responseBody, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \RuntimeException('Failed to decode response JSON: ' . json_last_error_msg());
            }

            return $data ?? [];
        } catch (RequestException $e) {
            $message = $e->getResponse() ? (string) $e->getResponse()->getBody() : $e->getMessage();
            throw new \RuntimeException('Failed to list address lists: ' . $message, $e->getCode(), $e);
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to list address lists: ' . $e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * Create an Address List
     *
     * Uses OCI WAAS API "CreateAddressList" endpoint.
     * Reference: https://docs.oracle.com/en-us/iaas/api/#/en/waas/20181116/AddressList/CreateAddressList
     *
     * @param array $createAddressListDetails Request body payload per OCI spec
     * @param array $extraHeaders Optional associative headers (e.g., 'opc-request-id')
     * @return array Decoded JSON response
     */
    public function createAddressList(array $createAddressListDetails, array $extraHeaders = []): array
    {
        $client = $this->createClient();

        $path = '/20181116/addressLists';
        $body = json_encode($createAddressListDetails);

        if ($body === false) {
            throw new \InvalidArgumentException('Failed to encode request body to JSON.');
        }

        $headers = $this->generateAuthHeaders('POST', $path, $body);

        foreach ($extraHeaders as $key => $value) {
            $headers[$key] = $value;
        }

        try {
            $response = $client->request('POST', $path, [
                'headers' => $headers,
                'body' => $body,
            ]);

            $responseBody = (string) $response->getBody();
            $data = json_decode($responseBody, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \RuntimeException('Failed to decode response JSON: ' . json_last_error_msg());
            }

            return $data ?? [];
        } catch (RequestException $e) {
            $message = $e->getResponse() ? (string) $e->getResponse()->getBody() : $e->getMessage();
            throw new \RuntimeException('Failed to create address list: ' . $message, $e->getCode(), $e);
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to create address list: ' . $e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * Get an Address List
     *
     * Uses OCI WAAS API "GetAddressList" endpoint.
     * Reference: https://docs.oracle.com/en-us/iaas/api/#/en/waas/20181116/AddressList/GetAddressList
     *
     * @param string $addressListId The OCID of the Address List
     * @param array $extraHeaders Optional associative headers (e.g., 'opc-request-id')
     * @return array Decoded JSON response
     */
    public function getAddressList(string $addressListId, array $extraHeaders = []): array
    {
        $client = $this->createClient();

        $path = '/20181116/addressLists/' . $addressListId;

        $headers = $this->generateAuthHeaders('GET', $path);

        foreach ($extraHeaders as $key => $value) {
            $headers[$key] = $value;
        }

        try {
            $response = $client->request('GET', $path, [
                'headers' => $headers,
            ]);

            $responseBody = (string) $response->getBody();
            $data = json_decode($responseBody, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \RuntimeException('Failed to decode response JSON: ' . json_last_error_msg());
            }

            return $data ?? [];
        } catch (RequestException $e) {
            $message = $e->getResponse() ? (string) $e->getResponse()->getBody() : $e->getMessage();
            throw new \RuntimeException('Failed to get address list: ' . $message, $e->getCode(), $e);
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to get address list: ' . $e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * Update an Address List
     *
     * Uses OCI WAAS API "UpdateAddressList" endpoint.
     * Reference: https://docs.oracle.com/en-us/iaas/api/#/en/waas/20181116/AddressList/UpdateAddressList
     *
     * @param string $addressListId The OCID of the Address List
     * @param array $updateAddressListDetails Request body payload per OCI spec
     * @param array $extraHeaders Optional associative headers (e.g., 'if-match', 'opc-request-id')
     * @return array Decoded JSON response
     */
    public function updateAddressList(string $addressListId, array $updateAddressListDetails, array $extraHeaders = []): array
    {
        $client = $this->createClient();

        $path = '/20181116/addressLists/' . $addressListId;
        $body = json_encode($updateAddressListDetails);

        if ($body === false) {
            throw new \InvalidArgumentException('Failed to encode request body to JSON.');
        }

        $headers = $this->generateAuthHeaders('PUT', $path, $body);

        foreach ($extraHeaders as $key => $value) {
            $headers[$key] = $value;
        }

        try {
            $response = $client->request('PUT', $path, [
                'headers' => $headers,
                'body' => $body,
            ]);

            $responseBody = (string) $response->getBody();
            $data = json_decode($responseBody, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \RuntimeException('Failed to decode response JSON: ' . json_last_error_msg());
            }

            return $data ?? [];
        } catch (RequestException $e) {
            $message = $e->getResponse() ? (string) $e->getResponse()->getBody() : $e->getMessage();
            throw new \RuntimeException('Failed to update address list: ' . $message, $e->getCode(), $e);
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to update address list: ' . $e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * Delete an Address List
     *
     * Uses OCI WAAS API "DeleteAddressList" endpoint.
     * Reference: https://docs.oracle.com/en-us/iaas/api/#/en/waas/20181116/AddressList/DeleteAddressList
     *
     * @param string $addressListId The OCID of the Address List
     * @param array $extraHeaders Optional associative headers (e.g., 'if-match', 'opc-request-id')
     * @return array Decoded JSON response (usually empty for DELETE operations)
     */
    public function deleteAddressList(string $addressListId, array $extraHeaders = []): array
    {
        $client = $this->createClient();

        $path = '/20181116/addressLists/' . $addressListId;

        $headers = $this->generateAuthHeaders('DELETE', $path);

        foreach ($extraHeaders as $key => $value) {
            $headers[$key] = $value;
        }

        try {
            $response = $client->request('DELETE', $path, [
                'headers' => $headers,
            ]);

            $responseBody = (string) $response->getBody();
            
            // DELETE operations may return empty body (204 No Content)
            if (empty($responseBody)) {
                return [];
            }

            $data = json_decode($responseBody, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \RuntimeException('Failed to decode response JSON: ' . json_last_error_msg());
            }

            return $data ?? [];
        } catch (RequestException $e) {
            $message = $e->getResponse() ? (string) $e->getResponse()->getBody() : $e->getMessage();
            throw new \RuntimeException('Failed to delete address list: ' . $message, $e->getCode(), $e);
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to delete address list: ' . $e->getMessage(), $e->getCode(), $e);
        }
    }
}

