<?php

/**
 * Example: Update an Address List
 *
 * Demonstrates how to use WAASClient::updateAddressList to update an
 * existing Address List.
 *
 * API reference:
 * https://docs.oracle.com/en-us/iaas/api/#/en/waas/20181116/AddressList/UpdateAddressList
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

    echo "=== OCI WAAS: Update Address List Example ===\n\n";

    // Provide the Address List OCID you want to update
    $addressListId = 'ocid1.waasaddresslist.oc1..your_address_list_ocid';

    // Build the request body per UpdateAddressListDetails spec
    // Adjust fields according to your needs and the OCI documentation
    $updateAddressListDetails = [
        'displayName' => 'My Address List',
        'addresses' => [
            '192.0.2.10',
            '198.51.100.0/24',
        ],
        // Optional: tags
        // 'freeformTags' => ['env' => 'dev'],
        // 'definedTags' => ['Operations' => ['CostCenter' => '42']],
    ];

    // Optional headers, e.g. for concurrency control using ETag
    $extraHeaders = [
        // 'if-match' => 'the-etag-from-a-previous-get',
        // 'opc-request-id' => 'your-request-id-123',
    ];

    $result = $client->updateAddressList($addressListId, $updateAddressListDetails, $extraHeaders);

    echo "Update succeeded. Response:\n";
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





