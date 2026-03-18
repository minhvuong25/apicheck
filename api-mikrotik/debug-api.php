<?php
// Debug test script
$baseUrl = 'https://apizip.com/api-mikrotik';
$apiKey = 'test-api-key-123';

echo "=== Debug: Checking redirects and headers ===\n\n";

$ch = curl_init($baseUrl . '/list');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $apiKey,
    'Content-Type: application/json'
]);

$result = curl_exec($ch);
$header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
$headers = substr($result, 0, $header_size);
$body = substr($result, $header_size);

echo "Headers received:\n";
echo $headers . "\n";
echo "Body:\n";
echo $body . "\n";

curl_close($ch);
