<?php
// Test script for API
$baseUrl = 'https://apizip.com/api-mikrotik';
$apiKey = 'test-api-key-123';

echo "=== Testing API Endpoints ===\n\n";

// Test 1: Health
echo "1. GET /health\n";
$ch = curl_init($baseUrl . '/health');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$result = curl_exec($ch);
echo $result . "\n\n";

// Test 2: Test connection
echo "2. GET /test\n";
$ch = curl_init($baseUrl . '/test');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$result = curl_exec($ch);
echo $result . "\n\n";

// Test 3: List proxies (with auth)
echo "3. GET /list (with auth)\n";
$ch = curl_init($baseUrl . '/list');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $apiKey]);
$result = curl_exec($ch);
echo $result . "\n\n";

// Test 4: Interfaces
echo "4. GET /interfaces (with auth)\n";
$ch = curl_init($baseUrl . '/interfaces');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $apiKey]);
$result = curl_exec($ch);
echo $result . "\n\n";

// Test 5: Slots
echo "5. GET /slots (with auth)\n";
$ch = curl_init($baseUrl . '/slots');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $apiKey]);
$result = curl_exec($ch);
echo $result . "\n\n";

// Test 6: Create proxy
echo "6. POST /create (with auth)\n";
$ch = curl_init($baseUrl . '/create');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $apiKey,
    'Content-Type: application/json'
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['interface' => 'wan1-pppoe-out5']));
$result = curl_exec($ch);
echo $result . "\n\n";

curl_close($ch);
echo "=== Done ===";
