<?php

require_once __DIR__ . '/../Config/helpers.php';
require_once __DIR__ . '/../Library/MikroTikAPI.php';

/**
 * Proxy Controller - Xử lý các request liên quan đến Proxy
 */
class ProxyController
{
    private $mikrotik;
    private $config;

    public function __construct()
    {
        $this->config = Config::load();
        
        // Khởi tạo MikroTik API
        $this->mikrotik = new MikroTikAPI(
            $this->config['mikrotik']['host'],
            $this->config['mikrotik']['port'],
            $this->config['mikrotik']['username'],
            $this->config['mikrotik']['password'],
            $this->config['mikrotik']['debug'] ?? false,
            $this->config['mikrotik']['mock_mode'] ?? false
        );
    }

    /**
     * Tạo mới proxy user
     * POST /api/proxy/create
     */
    public function create()
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            // Lấy tham số
            $username = $input['username'] ?? $this->generateUsername();
            $password = $input['password'] ?? $this->generatePassword();
            $interface = $input['interface'] ?? '';
            $dstPort = $input['port'] ?? $this->config['proxy']['default_port'];
            
            // Kết nối và tạo user
            $this->mikrotik->connect();
            
            // Thử tạo user theo PPPoE (phổ biến hơn cho 3G/4G proxy)
            try {
                $response = $this->mikrotik->createPPPSecret(
                    $username,
                    $password,
                    'pppoe',
                    'default',
                    $interface
                );
            } catch (Exception $e) {
                // Nếu PPPoE không được, thử proxy thường
                $response = $this->mikrotik->createProxyUser(
                    $username,
                    $password,
                    $interface,
                    $dstPort
                );
            }
            
            $this->mikrotik->disconnect();
            
            return $this->jsonResponse([
                'success' => true,
                'message' => 'Tạo proxy user thành công',
                'data' => [
                    'username' => $username,
                    'password' => $password,
                    'interface' => $interface,
                    'port' => $dstPort,
                    'proxy_type' => 'pppoe'
                ]
            ], 201);
            
        } catch (Exception $e) {
            return $this->jsonResponse([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Lấy danh sách tất cả proxy users
     * GET /api/proxy/list
     */
    public function listAll()
    {
        try {
            $this->mikrotik->connect();
            
            // Lấy cả PPP secrets và proxy users
            $pppSecrets = $this->mikrotik->getPPPSecrets();
            $proxyUsers = $this->mikrotik->getProxyUsers();
            
            $this->mikrotik->disconnect();
            
            return $this->jsonResponse([
                'success' => true,
                'data' => [
                    'ppp_secrets' => $pppSecrets,
                    'proxy_users' => $proxyUsers,
                    'total_ppp' => count($pppSecrets),
                    'total_proxy' => count($proxyUsers)
                ]
            ]);
            
        } catch (Exception $e) {
            return $this->jsonResponse([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Lấy thông tin một proxy user cụ thể
     * GET /api/proxy/show?username=xxx
     */
    public function show()
    {
        try {
            $username = $_GET['username'] ?? '';
            
            if (empty($username)) {
                return $this->jsonResponse([
                    'success' => false,
                    'message' => 'Thiếu username'
                ], 400);
            }
            
            $this->mikrotik->connect();
            
            // Tìm trong PPP secrets
            $secrets = $this->mikrotik->getPPPSecrets();
            $user = null;
            
            foreach ($secrets as $secret) {
                if ($secret['name'] === $username) {
                    $user = $secret;
                    break;
                }
            }
            
            // Nếu không có trong PPP, tìm trong proxy users
            if (!$user) {
                $proxyUsers = $this->mikrotik->getProxyUsers();
                foreach ($proxyUsers as $pu) {
                    if ($pu['user'] === $username) {
                        $user = $pu;
                        break;
                    }
                }
            }
            
            $this->mikrotik->disconnect();
            
            if (!$user) {
                return $this->jsonResponse([
                    'success' => false,
                    'message' => 'Không tìm thấy user'
                ], 404);
            }
            
            return $this->jsonResponse([
                'success' => true,
                'data' => $user
            ]);
            
        } catch (Exception $e) {
            return $this->jsonResponse([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Xóa proxy user
     * DELETE /api/proxy/delete
     */
    public function delete()
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $username = $input['username'] ?? '';
            
            if (empty($username)) {
                return $this->jsonResponse([
                    'success' => false,
                    'message' => 'Thiếu username'
                ], 400);
            }
            
            $this->mikrotik->connect();
            
            // Tìm và xóa trong PPP secrets
            $secrets = $this->mikrotik->getPPPSecrets();
            $deleted = false;
            
            foreach ($secrets as $secret) {
                if ($secret['name'] === $username) {
                    $this->mikrotik->deletePPPSecret($secret['.id']);
                    $deleted = true;
                    break;
                }
            }
            
            // Nếu không có trong PPP, tìm trong proxy users
            if (!$deleted) {
                $proxyUsers = $this->mikrotik->getProxyUsers();
                foreach ($proxyUsers as $pu) {
                    if ($pu['user'] === $username) {
                        $this->mikrotik->deleteProxyUser($pu['.id']);
                        $deleted = true;
                        break;
                    }
                }
            }
            
            $this->mikrotik->disconnect();
            
            if (!$deleted) {
                return $this->jsonResponse([
                    'success' => false,
                    'message' => 'Không tìm thấy user'
                ], 404);
            }
            
            return $this->jsonResponse([
                'success' => true,
                'message' => 'Xóa user thành công'
            ]);
            
        } catch (Exception $e) {
            return $this->jsonResponse([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Enable/Disable proxy user
     * POST /api/proxy/toggle
     */
    public function toggle()
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $username = $input['username'] ?? '';
            $action = $input['action'] ?? 'disable'; // enable hoặc disable
            
            if (empty($username)) {
                return $this->jsonResponse([
                    'success' => false,
                    'message' => 'Thiếu username'
                ], 400);
            }
            
            $disabled = ($action === 'disable');
            
            $this->mikrotik->connect();
            
            // Tìm trong PPP secrets
            $secrets = $this->mikrotik->getPPPSecrets();
            $updated = false;
            
            foreach ($secrets as $secret) {
                if ($secret['name'] === $username) {
                    $this->mikrotik->setPPPSecretStatus($secret['.id'], $disabled);
                    $updated = true;
                    break;
                }
            }
            
            // Nếu không có trong PPP, tìm trong proxy users
            if (!$updated) {
                $proxyUsers = $this->mikrotik->getProxyUsers();
                foreach ($proxyUsers as $pu) {
                    if ($pu['user'] === $username) {
                        $this->mikrotik->setProxyUserStatus($pu['.id'], $disabled);
                        $updated = true;
                        break;
                    }
                }
            }
            
            $this->mikrotik->disconnect();
            
            if (!$updated) {
                return $this->jsonResponse([
                    'success' => false,
                    'message' => 'Không tìm thấy user'
                ], 404);
            }
            
            return $this->jsonResponse([
                'success' => true,
                'message' => ($action === 'disable' ? 'Vô hiệu hóa' : 'Kích hoạt') . ' user thành công'
            ]);
            
        } catch (Exception $e) {
            return $this->jsonResponse([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reset IP proxy (lấy IP mới)
     * POST /api/proxy/reset
     */
    public function reset()
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            $proxy = $input['proxy'] ?? ''; // Địa chỉ proxy hoặc interface
            
            if (empty($proxy)) {
                return $this->jsonResponse([
                    'success' => false,
                    'message' => 'Thiếu thông tin proxy'
                ], 400);
            }
            
            $this->mikrotik->connect();
            
            // Reset interface (sẽ lấy IP mới nếu là PPPoE)
            $response = $this->mikrotik->resetProxy($proxy);
            
            $this->mikrotik->disconnect();
            
            return $this->jsonResponse([
                'success' => true,
                'message' => 'Reset proxy thành công',
                'data' => [
                    'proxy' => $proxy,
                    'new_ip_obtained' => true
                ]
            ]);
            
        } catch (Exception $e) {
            return $this->jsonResponse([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Lấy danh sách interfaces có sẵn
     * GET /api/proxy/interfaces
     */
    public function getInterfaces()
    {
        try {
            $this->mikrotik->connect();
            
            $interfaces = $this->mikrotik->getInterfaces();
            $pppoeInterfaces = $this->mikrotik->getPPPoEServerInterfaces();
            
            $this->mikrotik->disconnect();
            
            // Lọc chỉ lấy WAN interfaces (PPPoE out)
            $wanInterfaces = array_filter($interfaces, function($iface) {
                return isset($iface['name']) && 
                       (strpos($iface['name'], 'pppoe-out') !== false || 
                        strpos($iface['name'], 'wan') !== false);
            });
            
            return $this->jsonResponse([
                'success' => true,
                'data' => [
                    'all_interfaces' => $interfaces,
                    'wan_interfaces' => array_values($wanInterfaces),
                    'pppoe_servers' => $pppoeInterfaces
                ]
            ]);
            
        } catch (Exception $e) {
            return $this->jsonResponse([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Kiểm tra slot trống
     * GET /api/proxy/slots
     */
    public function checkSlots()
    {
        try {
            $this->mikrotik->connect();
            
            // Lấy số lượng user hiện tại
            $pppSecrets = $this->mikrotik->getPPPSecrets();
            $interfaces = $this->mikrotik->getInterfaces();
            
            // Đếm số user trên mỗi interface
            $usersPerInterface = [];
            foreach ($pppSecrets as $secret) {
                $iface = $secret['interface'] ?? 'unknown';
                if (!isset($usersPerInterface[$iface])) {
                    $usersPerInterface[$iface] = 0;
                }
                $usersPerInterface[$iface]++;
            }
            
            // Lấy danh sách WAN interfaces
            $wanInterfaces = array_filter($interfaces, function($iface) {
                return isset($iface['name']) && strpos($iface['name'], 'pppoe-out') !== false;
            });
            
            $this->mikrotik->disconnect();
            
            // Tính toán slot trống
            $totalWans = count($wanInterfaces);
            $maxUsersPerWan = 50; // Có thể config
            $totalSlots = $totalWans * $maxUsersPerWan;
            $usedSlots = count($pppSecrets);
            $availableSlots = $totalSlots - $usedSlots;
            
            // Tìm interface ít người dùng nhất
            $bestInterface = '';
            $minUsers = PHP_INT_MAX;
            
            foreach ($wanInterfaces as $iface) {
                $name = $iface['name'];
                $users = $usersPerInterface[$name] ?? 0;
                if ($users < $minUsers) {
                    $minUsers = $users;
                    $bestInterface = $name;
                }
            }
            
            return $this->jsonResponse([
                'success' => true,
                'data' => [
                    'total_wan_interfaces' => $totalWans,
                    'total_slots' => $totalSlots,
                    'used_slots' => $usedSlots,
                    'available_slots' => $availableSlots,
                    'users_per_interface' => $usersPerInterface,
                    'recommended_interface' => $bestInterface,
                    'users_on_recommended' => $minUsers
                ]
            ]);
            
        } catch (Exception $e) {
            return $this->jsonResponse([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Test kết nối MikroTik
     * GET /api/proxy/test?host=192.168.1.1&username=admin&password=xxx&mock=1
     */
    public function test()
    {
        try {
            // Lấy thông tin từ query params hoặc config
            $host = $_GET['host'] ?? $this->config['mikrotik']['host'];
            $port = $_GET['port'] ?? $this->config['mikrotik']['port'];
            $username = $_GET['username'] ?? $this->config['mikrotik']['username'];
            $password = $_GET['password'] ?? $this->config['mikrotik']['password'];
            
            // Mock mode từ query params hoặc config
            $mockMode = isset($_GET['mock']) 
                ? ($_GET['mock'] === '1' || $_GET['mock'] === 'true') 
                : ($this->config['mikrotik']['mock_mode'] ?? true);
            
            // Tạo MikroTik instance mới với thông tin được truyền
            $mikrotik = new MikroTikAPI($host, $port, $username, $password, $this->config['mikrotik']['debug'] ?? false);
            $mikrotik->setMockMode($mockMode);
            
            $mikrotik->connect();
            $mikrotik->disconnect();
            
            return $this->jsonResponse([
                'success' => true,
                'message' => 'Kết nối MikroTik thành công',
                'data' => [
                    'host' => $host,
                    'port' => $port,
                    'username' => $username,
                    'mock_mode' => $mikrotik->isMockMode()
                ]
            ]);
            
        } catch (Exception $e) {
            return $this->jsonResponse([
                'success' => false,
                'message' => 'Kết nối thất bại: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Tạo username ngẫu nhiên
     */
    private function generateUsername()
    {
        $prefix = $this->config['proxy']['username_prefix'];
        $random = substr(md5(uniqid(rand(), true)), 0, 6);
        return $prefix . $random;
    }

    /**
     * Tạo password ngẫu nhiên
     */
    private function generatePassword()
    {
        $length = $this->config['proxy']['password_length'];
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $password = '';
        
        for ($i = 0; $i < $length; $i++) {
            $password .= $chars[rand(0, strlen($chars) - 1)];
        }
        
        return $password;
    }

    /**
     * Trả về JSON response
     */
    private function jsonResponse($data, $statusCode = 200)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }
}
