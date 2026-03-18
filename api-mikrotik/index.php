<?php

/**
 * MikroTik Proxy API - Main Entry Point
 * Xử lý routing và authentication
 */

// Hiển thị lỗi để debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/app/Config/helpers.php';
require_once __DIR__ . '/app/Controllers/ProxyController.php';

// Cấu hình
$config = Config::load();
$apiKey = $config['api']['key'];

/**
 * Xác thực API Key
 */
function authenticate($apiKey)
{
    // Lấy headers một cách tương thích
    $headers = [];
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
    } else {
        foreach ($_SERVER as $key => $value) {
            if (strpos($key, 'HTTP_') === 0) {
                $headers[str_replace(' ', '-', ucwords(str_replace('_', ' ', strtolower(substr($key, 5)))))] = $value;
            }
        }
    }
    
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    
    if (empty($authHeader)) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Thiếu Authorization header'
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // Kiểm tra Bearer token
    if (preg_match('/Bearer\s+(.+)/i', $authHeader, $matches)) {
        $token = $matches[1];
        
        if ($token === $apiKey) {
            return true;
        }
    }
    
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'API Key không hợp lệ'
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Parse request URL
 */
function parseRequest()
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $path = parse_url($uri, PHP_URL_PATH);
    
    // Remove query string if any
    if (($pos = strpos($path, '?')) !== false) {
        $path = substr($path, 0, $pos);
    }
    
    // Remove base path /api-mikrotik 
    $path = str_replace('/api-mikrotik', '', $path);
    
    // Remove all leading/trailing slashes
    $path = trim($path, '/');
    
    // If path is empty or index.php, treat as root
    if ($path === '' || strtolower($path) === 'index.php') {
        $path = '';
    }
    
    return [
        'method' => $_SERVER['REQUEST_METHOD'] ?? 'GET',
        'path' => $path,
        'query' => $_GET ?? []
    ];
}

/**
 * Serve Test UI
 */
function serveTestUI()
{
    $html = <<<'HTML'
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MikroTik Proxy API - Test Console</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #e74c3c;
            --success-color: #27ae60;
            --warning-color: #f39c12;
            --dark-bg: #1a1a2e;
            --card-bg: #16213e;
            --border-color: #0f3460;
        }
        body {
            background: linear-gradient(135deg, var(--dark-bg) 0%, #0f0f23 100%);
            min-height: 100vh;
            color: #fff;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .navbar {
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }
        .navbar-brand { font-weight: 700; letter-spacing: 1px; }
        .main-container { padding: 30px 0; min-height: calc(100vh - 56px); }
        .main-container .row { align-items: flex-start; }
        .api-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
            overflow: hidden;
        }
        .api-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
            border-color: var(--secondary-color);
        }
        .api-card .card-header {
            background: linear-gradient(90deg, var(--primary-color), transparent);
            border-bottom: 1px solid var(--border-color);
            padding: 15px 20px;
        }
        .api-card .card-body { padding: 20px; }
        .method-badge {
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 6px;
            font-size: 12px;
            text-transform: uppercase;
        }
        .method-get { background: #3498db; color: white; }
        .method-post { background: #27ae60; color: white; }
        .method-delete { background: #e74c3c; color: white; }
        .method-put { background: #f39c12; color: white; }
        .endpoint-path {
            font-family: 'Courier New', monospace;
            color: #a8ff60;
            font-size: 14px;
            background: rgba(0,0,0,0.3);
            padding: 8px 12px;
            border-radius: 6px;
            display: inline-block;
            margin-top: 8px;
        }
        .form-control, .form-select {
            background: rgba(255,255,255,0.1);
            border: 1px solid var(--border-color);
            color: #fff;
        }
        .form-control:focus, .form-select:focus {
            background: rgba(255,255,255,0.15);
            border-color: var(--secondary-color);
            color: #fff;
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
        }
        .form-control::placeholder { color: rgba(255,255,255,0.5); }
        .form-select option { background: var(--card-bg); color: #fff; }
        .btn-primary {
            background: linear-gradient(90deg, var(--secondary-color), #2980b9);
            border: none;
            font-weight: 600;
            padding: 10px 25px;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            background: linear-gradient(90deg, #2980b9, var(--secondary-color));
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.4);
        }
        .btn-danger {
            background: linear-gradient(90deg, #e74c3c, #c0392b);
            border: none;
            font-weight: 600;
        }
        .btn-warning {
            background: linear-gradient(90deg, #f39c12, #e67e22);
            border: none;
            color: #fff;
            font-weight: 600;
        }
        .response-area {
            background: #0d1117;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 15px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            max-height: 300px;
            overflow-y: auto;
            white-space: pre-wrap;
            word-break: break-all;
        }
        .response-success { border-color: var(--success-color); }
        .response-error { border-color: var(--accent-color); }
        .json-key { color: #ff79c6; }
        .json-string { color: #f1fa8c; }
        .json-number { color: #bd93f9; }
        .json-boolean { color: #ff5555; }
        .json-null { color: #6272a4; }
        .loader {
            border: 3px solid rgba(255,255,255,0.1);
            border-top: 3px solid var(--secondary-color);
            border-radius: 50%;
            width: 20px;
            height: 20px;
            animation: spin 1s linear infinite;
            display: inline-block;
            margin-right: 8px;
        }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        .status-indicator {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 8px;
        }
        .status-online { background: var(--success-color); box-shadow: 0 0 10px var(--success-color); }
        .status-offline { background: var(--accent-color); box-shadow: 0 0 10px var(--accent-color); }
        .status-warning { background: var(--warning-color); box-shadow: 0 0 10px var(--warning-color); }
        .config-section {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .sidebar {
            position: sticky;
            top: 20px;
            max-height: calc(100vh - 100px);
            overflow-y: auto;
            overflow-x: hidden;
        }
        .sidebar .response-area { max-height: 180px; }
        .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 10px 15px;
            border-radius: 8px;
            margin-bottom: 5px;
            transition: all 0.3s ease;
        }
        .nav-link:hover, .nav-link.active {
            background: rgba(52, 152, 219, 0.2);
            color: #fff;
        }
        .nav-link i { width: 25px; }
        .section-title {
            border-bottom: 2px solid var(--secondary-color);
            padding-bottom: 10px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        .quick-action-btn {
            width: 100%;
            text-align: left;
            padding: 12px 15px;
            margin-bottom: 10px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            background: rgba(255,255,255,0.05);
            color: #fff;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .quick-action-btn:hover {
            background: rgba(52, 152, 219, 0.2);
            border-color: var(--secondary-color);
            transform: translateX(5px);
        }
        .quick-action-btn i {
            width: 25px;
            color: var(--secondary-color);
        }
        .environment-selector .btn-group .btn { font-size: 12px; padding: 6px 10px; }
        .environment-selector .btn-check:checked + .btn-outline-primary {
            background-color: #3498db; border-color: #3498db; color: white;
        }
        .environment-selector .btn-check:checked + .btn-outline-success {
            background-color: #27ae60; border-color: #27ae60; color: white;
        }
        .main-content-col {
            position: relative;
            z-index: 1;
            min-height: 400px;
        }
        @media (max-width: 991px) {
            .sidebar { position: relative; top: 0; max-height: none; }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <i class="fas fa-network-wired me-2"></i>
                MikroTik Proxy API
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <span class="nav-link">
                            <span class="status-indicator" id="healthStatus"></span>
                            <span id="healthText">Checking...</span>
                        </span>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <div class="container main-container">
        <div class="row">
            <div class="col-lg-3">
                <div class="sidebar">
                    <div class="config-section">
                        <h6 class="section-title"><i class="fas fa-globe me-2"></i>Môi trường</h6>
                        <div class="environment-selector mb-3">
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="envMode" id="envTest" value="test" checked autocomplete="off">
                                <label class="btn btn-sm btn-outline-primary" for="envTest"><i class="fas fa-flask me-1"></i>Test (Mock)</label>
                                <input type="radio" class="btn-check" name="envMode" id="envReal" value="real" autocomplete="off">
                                <label class="btn btn-sm btn-outline-success" for="envReal"><i class="fas fa-server me-1"></i>Real</label>
                            </div>
                        </div>
                    </div>
                    <div class="config-section" id="mikrotikConfig">
                        <h6 class="section-title"><i class="fas fa-network-wired me-2"></i>MikroTik Settings</h6>
                        <div class="mb-2">
                            <label class="form-label small">Host</label>
                            <input type="text" class="form-control form-control-sm" id="testHost" placeholder="192.168.1.1" value="192.168.10.111">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Port</label>
                            <input type="number" class="form-control form-control-sm" id="testPort" placeholder="8728" value="8728">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Username</label>
                            <input type="text" class="form-control form-control-sm" id="testUsername" placeholder="admin" value="admin">
                        </div>
                        <div class="mb-2" id="passwordField">
                            <label class="form-label small">Password</label>
                            <input type="password" class="form-control form-control-sm" id="testPassword" placeholder="••••••••">
                        </div>
                        <div class="mb-3" id="mockModeField">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="testMockMode" checked>
                                <label class="form-check-label small" for="testMockMode">Mock Mode</label>
                            </div>
                        </div>
                        <button class="btn btn-primary btn-sm w-100" onclick="testConnection()"><i class="fas fa-sync-alt me-1"></i> Test Connection</button>
                        <div class="response-area mt-2" id="response-test" style="display:none;"></div>
                    </div>
                    <div class="config-section">
                        <h6 class="section-title"><i class="fas fa-cog me-2"></i>Cấu hình API</h6>
                        <div class="mb-3">
                            <label class="form-label">API URL</label>
                            <input type="text" class="form-control form-control-sm" id="apiUrl" value="https://apizip.com/api-mikrotik">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">API Key</label>
                            <input type="text" class="form-control form-control-sm" id="apiKey" value="test-api-key-123">
                        </div>
                        <button class="btn btn-outline-secondary btn-sm w-100" onclick="checkHealth()"><i class="fas fa-heartbeat me-1"></i> Health Check</button>
                    </div>
                    <div class="config-section">
                        <h6 class="section-title"><i class="fas fa-bolt me-2"></i>Thao tác nhanh</h6>
                        <button class="quick-action-btn" onclick="scrollToSection('create')"><i class="fas fa-plus-circle"></i> Create Proxy</button>
                        <button class="quick-action-btn" onclick="scrollToSection('list')"><i class="fas fa-list"></i> List Proxies</button>
                        <button class="quick-action-btn" onclick="scrollToSection('interfaces')"><i class="fas fa-network-wired"></i> Interfaces</button>
                        <button class="quick-action-btn" onclick="scrollToSection('slots')"><i class="fas fa-chart-pie"></i> Check Slots</button>
                    </div>
                </div>
            </div>
            <div class="col-lg-9 main-content-col">
                <div class="api-card" id="test">
                    <div class="card-header">
                        <h5 class="mb-0"><span class="method-badge method-get">GET</span><span class="ms-2">Test Connection</span></h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Kiểm tra kết nối tới MikroTik API</p>
                        <div class="endpoint-path">/api-mikrotik/test</div>
                        <button class="btn btn-primary mt-3" onclick="testConnection()"><i class="fas fa-play me-1"></i> Execute</button>
                        <div class="response-area mt-3" id="response-test"></div>
                    </div>
                </div>
                <div class="api-card">
                    <div class="card-header">
                        <h5 class="mb-0"><span class="method-badge method-get">GET</span><span class="ms-2">Health Check</span></h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Kiểm tra trạng thái hoạt động của API</p>
                        <div class="endpoint-path">/api-mikrotik/health</div>
                        <button class="btn btn-primary mt-3" onclick="healthCheck()"><i class="fas fa-play me-1"></i> Execute</button>
                        <div class="response-area mt-3" id="response-health"></div>
                    </div>
                </div>
                <div class="api-card" id="create">
                    <div class="card-header">
                        <h5 class="mb-0"><span class="method-badge method-post">POST</span><span class="ms-2">Create Proxy User</span></h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Tạo mới một proxy user trên MikroTik</p>
                        <div class="endpoint-path">/api-mikrotik/create</div>
                        <div class="row mt-3">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Username (optional)</label>
                                <input type="text" class="form-control" id="createUsername" placeholder="proxy_abc123">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Password (optional)</label>
                                <input type="text" class="form-control" id="createPassword" placeholder="pass123">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Interface (optional)</label>
                                <input type="text" class="form-control" id="createInterface" placeholder="wan1-pppoe-out15">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Port (optional)</label>
                                <input type="number" class="form-control" id="createPort" placeholder="8080">
                            </div>
                        </div>
                        <button class="btn btn-primary" onclick="createProxy()"><i class="fas fa-plus me-1"></i> Create</button>
                        <div class="response-area mt-3" id="response-create"></div>
                    </div>
                </div>
                <div class="api-card" id="list">
                    <div class="card-header">
                        <h5 class="mb-0"><span class="method-badge method-get">GET</span><span class="ms-2">List All Proxies</span></h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Lấy danh sách tất cả proxy users</p>
                        <div class="endpoint-path">/api-mikrotik/list</div>
                        <button class="btn btn-primary mt-3" onclick="listProxies()"><i class="fas fa-play me-1"></i> Execute</button>
                        <div class="response-area mt-3" id="response-list"></div>
                    </div>
                </div>
                <div class="api-card">
                    <div class="card-header">
                        <h5 class="mb-0"><span class="method-badge method-get">GET</span><span class="ms-2">Show Proxy User</span></h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Lấy thông tin chi tiết của một proxy user</p>
                        <div class="endpoint-path">/api-mikrotik/show?username=xxx</div>
                        <div class="row mt-3">
                            <div class="col-md-8 mb-3">
                                <label class="form-label">Username</label>
                                <input type="text" class="form-control" id="showUsername" placeholder="proxy_abc123">
                            </div>
                            <div class="col-md-4 mb-3 d-flex align-items-end">
                                <button class="btn btn-primary w-100" onclick="showProxy()"><i class="fas fa-search me-1"></i> Get Info</button>
                            </div>
                        </div>
                        <div class="response-area mt-3" id="response-show"></div>
                    </div>
                </div>
                <div class="api-card">
                    <div class="card-header">
                        <h5 class="mb-0"><span class="method-badge method-delete">DELETE</span><span class="ms-2">Delete Proxy User</span></h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Xóa một proxy user khỏi MikroTik</p>
                        <div class="endpoint-path">/api-mikrotik/delete</div>
                        <div class="row mt-3">
                            <div class="col-md-8 mb-3">
                                <label class="form-label">Username</label>
                                <input type="text" class="form-control" id="deleteUsername" placeholder="proxy_abc123">
                            </div>
                            <div class="col-md-4 mb-3 d-flex align-items-end">
                                <button class="btn btn-danger w-100" onclick="deleteProxy()"><i class="fas fa-trash me-1"></i> Delete</button>
                            </div>
                        </div>
                        <div class="response-area mt-3" id="response-delete"></div>
                    </div>
                </div>
                <div class="api-card">
                    <div class="card-header">
                        <h5 class="mb-0"><span class="method-badge method-post">POST</span><span class="ms-2">Enable/Disable Proxy</span></h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Bật hoặc tắt một proxy user</p>
                        <div class="endpoint-path">/api-mikrotik/toggle</div>
                        <div class="row mt-3">
                            <div class="col-md-5 mb-3">
                                <label class="form-label">Username</label>
                                <input type="text" class="form-control" id="toggleUsername" placeholder="proxy_abc123">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Action</label>
                                <select class="form-select" id="toggleAction">
                                    <option value="enable">Enable</option>
                                    <option value="disable">Disable</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3 d-flex align-items-end">
                                <button class="btn btn-primary w-100" onclick="toggleProxy()"><i class="fas fa-power-off me-1"></i> Execute</button>
                            </div>
                        </div>
                        <div class="response-area mt-3" id="response-toggle"></div>
                    </div>
                </div>
                <div class="api-card">
                    <div class="card-header">
                        <h5 class="mb-0"><span class="method-badge method-post">POST</span><span class="ms-2">Reset IP Proxy</span></h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Reset IP của một interface proxy (lấy IP mới)</p>
                        <div class="endpoint-path">/api-mikrotik/reset</div>
                        <div class="row mt-3">
                            <div class="col-md-8 mb-3">
                                <label class="form-label">Interface</label>
                                <input type="text" class="form-control" id="resetInterface" placeholder="wan1-pppoe-out15">
                            </div>
                            <div class="col-md-4 mb-3 d-flex align-items-end">
                                <button class="btn btn-warning w-100" onclick="resetProxy()"><i class="fas fa-redo me-1"></i> Reset IP</button>
                            </div>
                        </div>
                        <div class="response-area mt-3" id="response-reset"></div>
                    </div>
                </div>
                <div class="api-card" id="interfaces">
                    <div class="card-header">
                        <h5 class="mb-0"><span class="method-badge method-get">GET</span><span class="ms-2">List Interfaces</span></h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Lấy danh sách các WAN interfaces</p>
                        <div class="endpoint-path">/api-mikrotik/interfaces</div>
                        <button class="btn btn-primary mt-3" onclick="getInterfaces()"><i class="fas fa-play me-1"></i> Execute</button>
                        <div class="response-area mt-3" id="response-interfaces"></div>
                    </div>
                </div>
                <div class="api-card" id="slots">
                    <div class="card-header">
                        <h5 class="mb-0"><span class="method-badge method-get">GET</span><span class="ms-2">Check Available Slots</span></h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Kiểm tra số lượng slot trống và khuyến nghị interface</p>
                        <div class="endpoint-path">/api-mikrotik/slots</div>
                        <button class="btn btn-primary mt-3" onclick="checkSlots()"><i class="fas fa-play me-1"></i> Execute</button>
                        <div class="response-area mt-3" id="response-slots"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function getEnvMode() {
            return document.getElementById('envReal') && document.getElementById('envReal').checked ? 'real' : 'test';
        }
        function updateEnvMode() {
            const mode = getEnvMode();
            const mockModeField = document.getElementById('mockModeField');
            const mockCheckbox = document.getElementById('testMockMode');
            if (mode === 'real') {
                if (mockModeField) mockModeField.style.display = 'none';
                if (mockCheckbox) mockCheckbox.checked = false;
            } else {
                if (mockModeField) mockModeField.style.display = 'block';
                if (mockCheckbox) mockCheckbox.checked = true;
            }
        }
        document.addEventListener('DOMContentLoaded', function() {
            var r = document.getElementById('envReal'), t = document.getElementById('envTest');
            if (r) r.addEventListener('change', updateEnvMode);
            if (t) t.addEventListener('change', updateEnvMode);
            updateEnvMode();
        });
        function getApiUrl() { return document.getElementById('apiUrl').value.trim(); }
        function getApiKey() { return document.getElementById('apiKey').value.trim(); }
        function getHeaders() { return { 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + getApiKey() }; }
        function showLoading(elementId) { document.getElementById(elementId).innerHTML = '<span class="loader"></span> Loading...'; }
        function showResponse(elementId, data, isError = false) {
            const formatted = JSON.stringify(data, null, 2);
            const highlighted = syntaxHighlight(formatted);
            const element = document.getElementById(elementId);
            element.innerHTML = highlighted;
            element.className = 'response-area mt-3' + (isError ? ' response-error' : ' response-success');
        }
        function syntaxHighlight(json) {
            json = json.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            return json.replace(/("(\\u[a-zA-Z0-9]{4}|\\[^u]|[^\\"])*"(\s*:)?|\b(true|false|null)\b|-?\d+(?:\.\d*)?(?:[eE][+\-]?\d+)?)/g, function (match) {
                let cls = 'json-number';
                if (/^"/.test(match)) { if (/:$/.test(match)) { cls = 'json-key'; } else { cls = 'json-string'; } }
                else if (/true|false/.test(match)) { cls = 'json-boolean'; }
                else if (/null/.test(match)) { cls = 'json-null'; }
                return '<span class="' + cls + '">' + match + '</span>';
            });
        }
        function scrollToSection(id) { document.getElementById(id).scrollIntoView({ behavior: 'smooth' }); }
        async function checkHealth() {
            const statusEl = document.getElementById('healthStatus');
            const textEl = document.getElementById('healthText');
            statusEl.className = 'status-indicator status-warning';
            textEl.textContent = 'Checking...';
            try {
                const response = await fetch(getApiUrl() + '/health');
                const data = await response.json();
                if (data.success) { statusEl.className = 'status-indicator status-online'; textEl.textContent = 'Online'; }
                else { statusEl.className = 'status-indicator status-warning'; textEl.textContent = 'Warning'; }
            } catch (e) { statusEl.className = 'status-indicator status-offline'; textEl.textContent = 'Offline'; }
        }
        async function testConnection() {
            showLoading('response-test');
            document.getElementById('response-test').style.display = 'block';
            var mode = getEnvMode(), host = document.getElementById('testHost').value, port = document.getElementById('testPort').value, username = document.getElementById('testUsername').value, password = document.getElementById('testPassword').value;
            var mockMode = (mode === 'test');
            if (mode === 'real' && !password) { showResponse('response-test', { success: false, message: 'Vui lòng nhập password cho chế độ Real!' }, true); return; }
            var params = new URLSearchParams();
            if (host) params.append('host', host); if (port) params.append('port', port); if (username) params.append('username', username); if (password) params.append('password', password);
            params.append('mock', mockMode ? '1' : '0');
            try { var response = await fetch(getApiUrl() + '/test?' + params.toString()); var data = await response.json(); showResponse('response-test', data); } catch (e) { showResponse('response-test', { error: e.message }, true); }
        }
        async function healthCheck() { showLoading('response-health'); try { const response = await fetch(getApiUrl() + '/health'); const data = await response.json(); showResponse('response-health', data); } catch (e) { showResponse('response-health', { error: e.message }, true); } }
        async function createProxy() {
            showLoading('response-create');
            const payload = {};
            if (document.getElementById('createUsername').value) payload.username = document.getElementById('createUsername').value;
            if (document.getElementById('createPassword').value) payload.password = document.getElementById('createPassword').value;
            if (document.getElementById('createInterface').value) payload.interface = document.getElementById('createInterface').value;
            if (document.getElementById('createPort').value) payload.port = parseInt(document.getElementById('createPort').value);
            try { const response = await fetch(getApiUrl() + '/create', { method: 'POST', headers: getHeaders(), body: JSON.stringify(payload) }); const data = await response.json(); showResponse('response-create', data); } catch (e) { showResponse('response-create', { error: e.message }, true); }
        }
        async function listProxies() { showLoading('response-list'); try { const response = await fetch(getApiUrl() + '/list', { headers: getHeaders() }); const data = await response.json(); showResponse('response-list', data); } catch (e) { showResponse('response-list', { error: e.message }, true); } }
        async function showProxy() {
            const username = document.getElementById('showUsername').value;
            if (!username) { showResponse('response-show', { error: 'Please enter username' }, true); return; }
            showLoading('response-show');
            try { const response = await fetch(getApiUrl() + '/show?username=' + encodeURIComponent(username), { headers: getHeaders() }); const data = await response.json(); showResponse('response-show', data); } catch (e) { showResponse('response-show', { error: e.message }, true); }
        }
        async function deleteProxy() {
            const username = document.getElementById('deleteUsername').value;
            if (!username) { showResponse('response-delete', { error: 'Please enter username' }, true); return; }
            if (!confirm('Are you sure you want to delete proxy: ' + username + '?')) return;
            showLoading('response-delete');
            try { const response = await fetch(getApiUrl() + '/delete', { method: 'DELETE', headers: getHeaders(), body: JSON.stringify({ username }) }); const data = await response.json(); showResponse('response-delete', data); } catch (e) { showResponse('response-delete', { error: e.message }, true); }
        }
        async function toggleProxy() {
            const username = document.getElementById('toggleUsername').value;
            const action = document.getElementById('toggleAction').value;
            if (!username) { showResponse('response-toggle', { error: 'Please enter username' }, true); return; }
            showLoading('response-toggle');
            try { const response = await fetch(getApiUrl() + '/toggle', { method: 'POST', headers: getHeaders(), body: JSON.stringify({ username, action }) }); const data = await response.json(); showResponse('response-toggle', data); } catch (e) { showResponse('response-toggle', { error: e.message }, true); }
        }
        async function resetProxy() {
            const proxy = document.getElementById('resetInterface').value;
            if (!proxy) { showResponse('response-reset', { error: 'Please enter interface name' }, true); return; }
            if (!confirm('Reset IP for interface: ' + proxy + '?')) return;
            showLoading('response-reset');
            try { const response = await fetch(getApiUrl() + '/reset', { method: 'POST', headers: getHeaders(), body: JSON.stringify({ proxy }) }); const data = await response.json(); showResponse('response-reset', data); } catch (e) { showResponse('response-reset', { error: e.message }, true); }
        }
        async function getInterfaces() { showLoading('response-interfaces'); try { const response = await fetch(getApiUrl() + '/interfaces', { headers: getHeaders() }); const data = await response.json(); showResponse('response-interfaces', data); } catch (e) { showResponse('response-interfaces', { error: e.message }, true); } }
        async function checkSlots() { showLoading('response-slots'); try { const response = await fetch(getApiUrl() + '/slots', { headers: getHeaders() }); const data = await response.json(); showResponse('response-slots', data); } catch (e) { showResponse('response-slots', { error: e.message }, true); } }
        document.addEventListener('DOMContentLoaded', function() { setTimeout(checkHealth, 1000); });
    </script>
</body>
</html>
HTML;
    
    http_response_code(200);
    header('Content-Type: text/html; charset=utf-8');
    echo $html;
    exit;
}

// Xác thực tất cả các request (trừ health, test và test-ui)
$request = parseRequest();

// Nếu là root path '', serve test UI ngay lập tức (không cần auth)
if ($request['path'] === '') {
    serveTestUI();
    exit;
}

if (!in_array($request['path'], ['health', 'test', 'test-ui'])) {
    authenticate($apiKey);
}

// Routing
$controller = new ProxyController();

switch ($request['method']) {
    case 'GET':
        switch ($request['path']) {
            case '':
            case 'test-ui':
            case 'index.php':
                // Serve test UI
                serveTestUI();
                break;
            case 'list':
                $controller->listAll();
                break;
            case 'show':
                $controller->show();
                break;
            case 'interfaces':
                $controller->getInterfaces();
                break;
            case 'slots':
                $controller->checkSlots();
                break;
            case 'test':
                $controller->test();
                break;
            case 'health':
                http_response_code(200);
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => 'API đang hoạt động',
                    'timestamp' => date('Y-m-d H:i:s')
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                break;
            default:
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'message' => 'Endpoint không tồn tại'
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }
        break;
        
    case 'POST':
        switch ($request['path']) {
            case 'create':
                $controller->create();
                break;
            case 'toggle':
                $controller->toggle();
                break;
            case 'reset':
                $controller->reset();
                break;
            default:
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'message' => 'Endpoint không tồn tại'
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }
        break;
        
    case 'DELETE':
        switch ($request['path']) {
            case 'delete':
                $controller->delete();
                break;
            default:
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'message' => 'Endpoint không tồn tại'
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode([
            'success' => false,
            'message' => 'Method không được hỗ trợ'
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
