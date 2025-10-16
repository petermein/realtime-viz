<?php

/**
 * Example PHP script to ingest transaction data to a globe visual stream
 *
 * This script demonstrates how to send transaction data with source and destination
 * locations to create animated arcs on the 3D globe visualization.
 */

require_once 'vendor/autoload.php';

// Configuration
$apiUrl = 'http://localhost:8000/api/streams/transaction-globe/ingest';
$apiToken = 'your-api-token-here'; // Replace with actual API token

// Sample transaction data
$transactions = [
    [
        'source_location' => [
            'lat' => 40.7128,
            'lng' => -74.0060,
            'label' => 'New York',
        ],
        'destination_location' => [
            'lat' => 51.5074,
            'lng' => -0.1278,
            'label' => 'London',
        ],
        'amount' => [
            'value' => 1500,
            'currency' => 'USD',
        ],
        'metadata' => [
            'transaction_id' => 'TXN-001',
            'type' => 'wire_transfer',
            'color' => '#ff6600',
        ],
    ],
    [
        'source_location' => [
            'lat' => 35.6762,
            'lng' => 139.6503,
            'label' => 'Tokyo',
        ],
        'destination_location' => [
            'lat' => 37.7749,
            'lng' => -122.4194,
            'label' => 'San Francisco',
        ],
        'amount' => [
            'value' => 2500,
            'currency' => 'USD',
        ],
        'metadata' => [
            'transaction_id' => 'TXN-002',
            'type' => 'crypto_transfer',
            'color' => '#00ff66',
        ],
    ],
    [
        'source_location' => [
            'lat' => 48.8566,
            'lng' => 2.3522,
            'label' => 'Paris',
        ],
        'destination_location' => [
            'lat' => -33.8688,
            'lng' => 151.2093,
            'label' => 'Sydney',
        ],
        'amount' => [
            'value' => 800,
            'currency' => 'EUR',
        ],
        'metadata' => [
            'transaction_id' => 'TXN-003',
            'type' => 'payment',
            'color' => '#0066ff',
        ],
    ],
];

// Function to send data to the API
function sendTransaction($apiUrl, $apiToken, $transaction)
{
    $ch = curl_init();

    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($transaction));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer '.$apiToken,
        'Content-Type: application/json',
        'Accept: application/json',
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
        'http_code' => $httpCode,
        'response' => json_decode($response, true),
    ];
}

// Send transactions
echo "Sending transaction data to Visual Stream API...\n\n";

foreach ($transactions as $index => $transaction) {
    echo 'Sending transaction '.($index + 1)."...\n";

    $result = sendTransaction($apiUrl, $apiToken, $transaction);

    if ($result['http_code'] === 202) {
        echo "✓ Transaction sent successfully\n";
        echo "  From: {$transaction['source_location']['label']}\n";
        echo "  To: {$transaction['destination_location']['label']}\n";
        echo "  Amount: {$transaction['amount']['value']} {$transaction['amount']['currency']}\n";
    } else {
        echo "✗ Failed to send transaction\n";
        echo "  HTTP Code: {$result['http_code']}\n";
        echo '  Response: '.json_encode($result['response'])."\n";
    }

    echo "\n";

    // Wait 2 seconds between transactions for visual effect
    sleep(2);
}

echo "All transactions sent!\n";
echo "Check your globe visualization to see the animated arcs.\n";

