<?php

/**
 * MikroTik RouterOS API Client
 * Kết nối và điều khiển MikroTik qua RouterOS API
 * Hỗ trợ Mock Mode để test không cần MikroTik thật
 */
class MikroTikAPI
{
    private $socket;
    private $host;
    private $port;
    private $username;
    private $password;
    private $debug = false;
    private $connected = false;
    private $mockMode = false;
    
    // Mock data storage
    private $mockUsers = [];
    private $mockInterfaces = [];

    public function __construct($host, $port, $username, $password, $debug = false, $mockMode = false)
    {
        $this->host = $host;
        $this->port = $port;
        $this->username = $username;
        $this->password = $password;
        $this->debug = $debug;
        $this->mockMode = $mockMode;
        
        // Initialize mock data
        $this->initMockData();
    }

    /**
     * Initialize mock data
     */
    private function initMockData()
    {
        // Mock PPPoE interfaces
        for ($i = 1; $i <= 20; $i++) {
            $this->mockInterfaces[] = [
                '.id' => '*' . dechex($i),
                'name' => 'wan1-pppoe-out' . $i,
                'type' => 'pppoe-out',
                'running' => 'true',
                'disabled' => 'false'
            ];
        }
        
        // Mock PPP secrets (users)
        $this->mockUsers = [
            [
                '.id' => '*1',
                'name' => 'proxy_test001',
                'password' => 'test1234',
                'service' => 'pppoe',
                'profile' => 'default',
                'interface' => 'wan1-pppoe-out5',
                'disabled' => 'false',
                'comment' => 'Test user'
            ],
            [
                '.id' => '*2',
                'name' => 'proxy_test002',
                'password' => 'test5678',
                'service' => 'pppoe',
                'profile' => 'default',
                'interface' => 'wan1-pppoe-out3',
                'disabled' => 'false',
                'comment' => 'Test user 2'
            ]
        ];
    }

    /**
     * Kết nối đến MikroTik (hoặc mock)
     */
    public function connect()
    {
        if ($this->mockMode) {
            $this->connected = true;
            if ($this->debug) {
                echo "[MOCK] Connected to MikroTik (Mock Mode)\n";
            }
            return true;
        }
        
        $this->socket = @fsockopen($this->host, $this->port, $errno, $errstr, 10);
        
        if (!$this->socket) {
            throw new Exception("Không thể kết nối đến MikroTik: $errstr ($errno)");
        }

        stream_set_timeout($this->socket, 0, 100000);
        
        // Đọc response chào mừng
        $this->readResponse();
        
        // Login
        $this->login();
        $this->connected = true;
        
        return true;
    }

    /**
     * Đóng kết nối
     */
    public function disconnect()
    {
        if ($this->mockMode) {
            $this->connected = false;
            return;
        }
        
        if ($this->socket) {
            fclose($this->socket);
            $this->socket = null;
            $this->connected = false;
        }
    }

    /**
     * Kiểm tra trạng thái kết nối
     */
    public function isConnected()
    {
        return $this->connected;
    }
    
    /**
     * Set mock mode
     */
    public function setMockMode($mockMode)
    {
        $this->mockMode = $mockMode;
    }
    
    /**
     * Check if mock mode is enabled
     */
    public function isMockMode()
    {
        return $this->mockMode;
    }

    /**
     * Gửi lệnh login
     */
    private function login()
    {
        $this->write('/login');
        $response = $this->readResponse();
        
        // Nếu cần challenge
        if (isset($response['!trap'])) {
            throw new Exception("Login failed: " . json_encode($response));
        }
        
        // Gửi username và password đã mã hóa
        $this->write('/login');
        $this->write('=name=' . $this->username);
        $this->write('=password=' . $this->password);
        $this->write('');
        $response = $this->readResponse();
        
        if (isset($response['!trap'])) {
            throw new Exception("Login failed: " . $response['!trap'][0]['message']);
        }
    }

    /**
     * Gửi lệnh đến MikroTik
     */
    public function command($cmd, $params = [])
    {
        if (!$this->connected) {
            $this->connect();
        }

        if ($this->mockMode) {
            return $this->mockCommand($cmd, $params);
        }

        // Gửi lệnh
        $this->write($cmd);
        
        // Gửi các tham số
        foreach ($params as $key => $value) {
            $this->write("=$key=$value");
        }
        
        // Kết thúc lệnh
        $this->write('');
        
        // Đọc response
        $response = $this->readResponse();
        
        if ($this->debug) {
            echo "Command: $cmd\n";
            print_r($params);
            print_r($response);
        }
        
        return $response;
    }
    
    /**
     * Mock command handler
     */
    private function mockCommand($cmd, $params = [])
    {
        if ($this->debug) {
            echo "Mock Command: $cmd\n";
            print_r($params);
        }
        
        return ['!done' => true];
    }

    /**
     * Lấy danh sách proxy users
     */
    public function getProxyUsers()
    {
        $response = $this->command('/ip/proxy/access/print');
        return $this->parseResponse($response);
    }

    /**
     * Tạo mới proxy user
     */
    public function createProxyUser($username, $password, $interface = '', $dstPort = '')
    {
        $params = [
            'user' => $username,
            'pass' => $password,
        ];
        
        if (!empty($interface)) {
            $params['interface'] = $interface;
        }
        
        if (!empty($dstPort)) {
            $params['dst-port'] = $dstPort;
        }
        
        $response = $this->command('/ip/proxy/access/add', $params);
        
        if (isset($response['!trap'])) {
            throw new Exception($response['!trap'][0]['message']);
        }
        
        return $response;
    }

    /**
     * Xóa proxy user
     */
    public function deleteProxyUser($userId)
    {
        $response = $this->command('/ip/proxy/access/remove', ['=.id' => $userId]);
        
        if (isset($response['!trap'])) {
            throw new Exception($response['!trap'][0]['message']);
        }
        
        return $response;
    }

    /**
     * Enable/Disable proxy user
     */
    public function setProxyUserStatus($userId, $disabled = false)
    {
        $response = $this->command('/ip/proxy/access/set', [
            '=.id' => $userId,
            '=disabled' => $disabled ? 'yes' : 'no'
        ]);
        
        if (isset($response['!trap'])) {
            throw new Exception($response['!trap'][0]['message']);
        }
        
        return $response;
    }

    /**
     * Lấy danh sách PPPoE connections (cho proxy 3G/4G)
     */
    public function getPPPConnections()
    {
        $response = $this->command('/interface/pppoe-server/print');
        return $this->parseResponse($response);
    }

    /**
     * Lấy danh sách PPP secrets (users)
     */
    public function getPPPSecrets()
    {
        if ($this->mockMode) {
            return $this->mockUsers;
        }
        
        $response = $this->command('/ppp/secret/print');
        return $this->parseResponse($response);
    }

    /**
     * Tạo PPP secret (user proxy)
     */
    public function createPPPSecret($name, $password, $service = 'pppoe', $profile = 'default', $interface = '')
    {
        $params = [
            'name' => $name,
            'password' => $password,
            'service' => $service,
            'profile' => $profile,
        ];
        
        if (!empty($interface)) {
            $params['interface'] = $interface;
        }
        
        if ($this->mockMode) {
            // Mock tạo user
            $newId = '*' . dechex(count($this->mockUsers) + 1);
            $newUser = [
                '.id' => $newId,
                'name' => $name,
                'password' => $password,
                'service' => $service,
                'profile' => $profile,
                'interface' => $interface ?: 'wan1-pppoe-out1',
                'disabled' => 'false'
            ];
            $this->mockUsers[] = $newUser;
            return ['!done' => true, '.id' => $newId];
        }
        
        $response = $this->command('/ppp/secret/add', $params);
        
        if (isset($response['!trap'])) {
            throw new Exception($response['!trap'][0]['message']);
        }
        
        return $response;
    }

    /**
     * Xóa PPP secret
     */
    public function deletePPPSecret($userId)
    {
        if ($this->mockMode) {
            foreach ($this->mockUsers as $key => $user) {
                if ($user['.id'] === $userId || $user['name'] === $userId) {
                    unset($this->mockUsers[$key]);
                    $this->mockUsers = array_values($this->mockUsers);
                    return ['!done' => true];
                }
            }
            throw new Exception('User not found');
        }
        
        $response = $this->command('/ppp/secret/remove', ['=.id' => $userId]);
        
        if (isset($response['!trap'])) {
            throw new Exception($response['!trap'][0]['message']);
        }
        
        return $response;
    }

    /**
     * Enable/Disable PPP secret
     */
    public function setPPPSecretStatus($userId, $disabled = false)
    {
        $response = $this->command('/ppp/secret/set', [
            '=.id' => $userId,
            '=disabled' => $disabled ? 'yes' : 'no'
        ]);
        
        if (isset($response['!trap'])) {
            throw new Exception($response['!trap'][0]['message']);
        }
        
        return $response;
    }

    /**
     * Reset connection (cho proxy 3G/4G)
     */
    public function resetProxy($proxyAddress)
    {
        $response = $this->command('/interface/reset-counters', ['=.id' => $proxyAddress]);
        
        if (isset($response['!trap'])) {
            throw new Exception($response['!trap'][0]['message']);
        }
        
        return $response;
    }

    /**
     * Lấy danh sách interfaces
     */
    public function getInterfaces()
    {
        if ($this->mockMode) {
            return $this->mockInterfaces;
        }
        
        $response = $this->command('/interface/print');
        return $this->parseResponse($response);
    }

    /**
     * Lấy danh sách PPPoE server interfaces
     */
    public function getPPPoEServerInterfaces()
    {
        $response = $this->command('/interface/pppoe-server/print');
        return $this->parseResponse($response);
    }

    /**
     * Ghi dữ liệu vào socket
     */
    private function write($data)
    {
        fwrite($this->socket, $data . "\r\n");
    }

    /**
     * Đọc response từ MikroTik
     */
    private function readResponse()
    {
        $response = [];
        $content = '';
        
        while (true) {
            $line = fgets($this->socket, 4096);
            
            if ($line === false || trim($line) === '') {
                break;
            }
            
            $content .= $line;
            
            // Kiểm tra nếu là dấu hiệu kết thúc response
            if (trim($line) === '') {
                break;
            }
        }
        
        return $this->parseRawResponse($content);
    }

    /**
     * Parse raw response thành mảng
     */
    private function parseRawResponse($content)
    {
        $lines = explode("\r\n", $content);
        $response = [];
        
        foreach ($lines as $line) {
            $line = trim($line);
            
            if (empty($line)) {
                continue;
            }
            
            if (strpos($line, '!re') === 0) {
                // Response data
                $response[] = $this->parseLine($line);
            } elseif (strpos($line, '!trap') === 0) {
                // Error
                $response['!trap'] = [$this->parseLine($line)];
            } elseif (strpos($line, '!done') === 0) {
                // Done
                $response['!done'] = true;
            } elseif (strpos($line, '!fatal') === 0) {
                // Fatal error
                $response['!fatal'] = $line;
            }
        }
        
        return $response;
    }

    /**
     * Parse từng dòng response
     */
    private function parseLine($line)
    {
        $result = [];
        preg_match_all('/=([^=]+)=(.*)/', $line, $matches, PREG_SET_ORDER);
        
        foreach ($matches as $match) {
            $key = $match[1];
            $value = $match[2];
            $result[$key] = $value;
        }
        
        return $result;
    }

    /**
     * Parse response thành danh sách
     */
    private function parseResponse($response)
    {
        $result = [];
        
        foreach ($response as $item) {
            if (is_array($item) && !isset($item[0])) {
                $result[] = $item;
            }
        }
        
        return $result;
    }

    /**
     * Giải phóng bộ nhớ khi hủy đối tượng
     */
    public function __destruct()
    {
        $this->disconnect();
    }
}
