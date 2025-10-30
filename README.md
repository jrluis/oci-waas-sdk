# OCI WAAS PHP SDK

A PHP client for Oracle Cloud Infrastructure (OCI) Web Application Acceleration and Security (WAAS) Address Lists. It signs requests using `hitrov/oci-api-php-request-sign` and calls the OCI WAAS REST API via Guzzle.

## Features

- ✅ Address Lists: list, get, create, update, delete
- ✅ Change Address List compartment
- ✅ Request signing via `hitrov/oci-api-php-request-sign`
- ✅ Configurable region/endpoint
- ✅ Guzzle-based HTTP client

## Requirements

- PHP 8.1 or higher
- Valid OCI credentials (tenancy OCID, user OCID, API key fingerprint, private key)
- A compartment OCID (for list/create)

## Installation

```bash
composer require jrluis/oci-waas-sdk
```

## Quick start

```php
<?php
require_once 'vendor/autoload.php';

use Jrluis\OCI\WAAS\WAASClient;

$client = new WAASClient([
    'region' => 'us-ashburn-1', // optional; defaults to us-ashburn-1
    'tenancy_id' => 'ocid1.tenancy.oc1..xxxxx',
    'user_id' => 'ocid1.user.oc1..xxxxx',
    'fingerprint' => 'aa:bb:cc:...:zz',
    'private_key' => file_get_contents('/path/to/oci_api_key.pem'),
    'passphrase' => '', // optional
]);

// List address lists in a compartment
$lists = $client->listAddressLists([
    'compartmentId' => 'ocid1.compartment.oc1..xxxxx',
]);
print_r($lists);

// Create an address list
$created = $client->createAddressList([
    'compartmentId' => 'ocid1.compartment.oc1..xxxxx',
    'displayName' => 'My Blocked IPs',
    'addresses' => ['192.0.2.1', '198.51.100.0/24'],
]);
print_r($created);
```

## API reference

### `Jrluis\OCI\WAAS\WAASClient`

Constructor:

```php
public function __construct(array $config)
```

Config keys:

- `region` (string, optional; default `us-ashburn-1`)
- `endpoint` (string, optional; derived from region if omitted)
- `tenancy_id` (string, required)
- `user_id` (string, required)
- `fingerprint` (string, required)
- `private_key` (string, required; contents of the private key)
- `passphrase` (string, optional)

Methods:

- `listAddressLists(array $queryParams = [], array $extraHeaders = []): array`
- `createAddressList(array $createAddressListDetails, array $extraHeaders = []): array`
- `getAddressList(string $addressListId, array $extraHeaders = []): array`
- `updateAddressList(string $addressListId, array $updateAddressListDetails, array $extraHeaders = []): array`
- `deleteAddressList(string $addressListId, array $extraHeaders = []): array`
- `changeAddressListCompartment(string $addressListId, array $changeAddressListCompartmentDetails, array $extraHeaders = []): array`
- Helpers: `getConfig(): array`, `isConfigured(): bool`

## Error handling

Wrap calls in try/catch as needed; methods throw `RuntimeException` with details from OCI responses when possible.

```php
try {
    $lists = $client->listAddressLists(['compartmentId' => 'ocid1.compartment.oc1..xxxxx']);
} catch (\RuntimeException $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
```

## Examples

See the `examples/` directory for complete, runnable scripts:
- `examples/list_address_lists.php`
- `examples/get_address_list.php`
- `examples/create_address_list.php`
- `examples/update_address_list.php`
- `examples/delete_address_list.php`
- `examples/change_address_list_compartment.php`

## Notes

- **Propagation time**: Some changes can take minutes to propagate.
- **Rate limits**: Consider OCI API rate limits for bulk operations.
- **API**: Uses WAAS Address List endpoints under `/20181116/addressLists`.

## License

MIT

## Contributing

Contributions are welcome! Please open a Pull Request.

## Support

- This library: open an issue on GitHub
- OCI documentation: https://docs.oracle.com/en-us/iaas/Content/WAF/Tasks/managingedgepolicies.htm
