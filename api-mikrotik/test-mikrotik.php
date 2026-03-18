<?php
// Test MikroTik connection
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/app/Config/helpers.php';
require_once __DIR__ . '/app/Library/MikroTikAPI.php';

$config = Config::load();

echo "<h2>Config:</h2>";
echo "<pre>";
print_r($config['mikrotik']);
echo "</pre>";

echo "<h2>Testing connection...</h2>";

try {
    $mikro = new MikroTikAPI(
        $config['mikrotik']['host'],
        $config['mikrotik']['port'],
        $config['mikrotik']['username'],
        $config['mikrotik']['password'],
        true
    );
    
    echo "<p>Connecting to {$config['mikrotik']['host']}:{$config['mikrotik']['port']}...</p>";
    
    $mikro->connect();
    
    echo "<p style='color:green'>Connected successfully!</p>";
    
    // Get interfaces
    $interfaces = $mikro->getInterfaces();
    echo "<h2>Interfaces:</h2>";
    echo "<pre>";
    print_r($interfaces);
    echo "</pre>";
    
    $mikro->disconnect();
    
} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
    echo "<p>Trace: " . $e->getTraceAsString() . "</p>";
}
