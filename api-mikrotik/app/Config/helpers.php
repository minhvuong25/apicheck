<?php

/**
 * Simple Config Loader
 */
class Config
{
    private static $config = [];

    public static function load()
    {
        if (empty(self::$config)) {
            self::$config = require __DIR__ . '/config.php';
        }
        return self::$config;
    }

    public static function get($key, $default = null)
    {
        $config = self::load();
        
        $keys = explode('.', $key);
        $value = $config;
        
        foreach ($keys as $k) {
            if (!isset($value[$k])) {
                return $default;
            }
            $value = $value[$k];
        }
        
        return $value;
    }

    public static function getDbConfig()
    {
        return [
            'host' => self::get('database.host', 'localhost'),
            'port' => self::get('database.port', 3306),
            'dbname' => self::get('database.database', 'proxy_manager'),
            'username' => self::get('database.username', 'root'),
            'password' => self::get('database.password', ''),
            'charset' => self::get('database.charset', 'utf8mb4'),
        ];
    }
}

/**
 * Simple Environment Helper
 */
function env($key, $default = null)
{
    $value = getenv($key);
    if ($value === false) {
        return $default;
    }
    return $value;
}
