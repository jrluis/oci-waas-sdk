<?php

/**
 * Example: List Address Lists
 *
 * Demonstrates how to use WAASClient::listAddressLists to retrieve
 * a collection of Address Lists with optional filters.
 *
 * API reference:
 * https://docs.oracle.com/en-us/iaas/api/#/en/waas/20181116/AddressList/ListAddressLists
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Jrluis\OCI\WAAS\WAASClient;

// Configuration
// Replace these with your actual OCI credentials
$config = [
    'tenancy_id' => 'ocid1.tenancy.oc1..your_tenancy_ocid',
    'user_id' => 'ocid1.user.oc1..your_user_ocid',
    'fingerprint' => 'your_api_key_fingerprint',
    'private_key' => file_get_contents('/path/to/your/private_key.pem'),
    'region' => 'us-ashburn-1', // Change to your region
    // Optional: if your private key is encrypted
    // 'passphrase' => 'your_passphrase',
];

try {
    $client = new WAASClient($config);

    if (!$client->isConfigured()) {
        throw new RuntimeException('WAAS client is not properly configured. Please check your credentials.');
    }

    echo "=== OCI WAAS: List Address Lists Example ===\n\n";

    // Optional: provide query filters per API spec
    $queryParams = [
        // 'compartmentId' => 'ocid1.compartment.oc1..your_compartment_ocid',
        // 'displayName' => 'My Address List',
        // 'limit' => 20,
        // 'page' => 'next-page-token',
        // 'sortBy' => 'timeCreated', // or 'displayName'
        // 'sortOrder' => 'DESC',     // or 'ASC'
    ];

    // Optional headers
    $extraHeaders = [
        // 'opc-request-id' => 'your-request-id-123',
    ];

    $result = $client->listAddressLists($queryParams, $extraHeaders);

    echo "List succeeded. Response:\n";
    echo json_encode($result, JSON_PRETTY_PRINT) . "\n";

    echo "\n=== Done ===\n";
} catch (\RuntimeException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
} catch (\Exception $e) {
    echo "Unexpected error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}



