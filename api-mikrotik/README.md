# MikroTik Proxy API

API để quản lý proxy 3G/4G trên MikroTik RouterOS.

## Cấu hình

Chỉnh sửa file `app/Config/config.php`:

```php
'mikrotik' => [
    'host' => '192.168.10.111',  // IP MikroTik
    'port' => 8728,              // Port RouterOS API
    'username' => 'admin',        // Username
    'password' => 'your-password', // Password
],

'api' => [
    'key' => 'your-secret-api-key-here',  // API Key xác thực
],
```

## Authentication

Tất cả API cần Bearer Token trong header:

```
Authorization: Bearer your-secret-api-key-here
```

## API Endpoints

### 1. Test kết nối
```
GET /api-mikrotik/test
```
Không cần auth header.

### 2. Health check
```
GET /api-mikrotik/health
```
Không cần auth header.

### 3. Tạo proxy user mới
```
POST /api-mikrotik/create
Content-Type: application/json

{
    "username": "proxy_abc123",      // Optional: tự động tạo nếu không có
    "password": "pass123",            // Optional: tự động tạo nếu không có
    "interface": "wan1-pppoe-out15",  // Optional: interface cụ thể
    "port": 8080                      // Optional: port proxy
}
```

Response:
```json
{
    "success": true,
    "message": "Tạo proxy user thành công",
    "data": {
        "username": "proxy_abc123",
        "password": "pass123",
        "interface": "wan1-pppoe-out15",
        "port": 8080,
        "proxy_type": "pppoe"
    }
}
```

### 4. Lấy danh sách tất cả proxy
```
GET /api-mikrotik/list
```

### 5. Lấy thông tin một user
```
GET /api-mikrotik/show?username=proxy_abc123
```

### 6. Xóa proxy user
```
DELETE /api-mikrotik/delete
Content-Type: application/json

{
    "username": "proxy_abc123"
}
```

### 7. Enable/Disable proxy user
```
POST /api-mikrotik/toggle
Content-Type: application/json

{
    "username": "proxy_abc123",
    "action": "disable"  // hoặc "enable"
}
```

### 8. Reset IP proxy (lấy IP mới)
```
POST /api-mikrotik/reset
Content-Type: application/json

{
    "proxy": "wan1-pppoe-out15"  // interface cần reset
}
```

### 9. Lấy danh sách interfaces
```
GET /api-mikrotik/interfaces
```

### 10. Kiểm tra slot trống
```
GET /api-mikrotik/slots
```

Response:
```json
{
    "success": true,
    "data": {
        "total_wan_interfaces": 20,
        "total_slots": 1000,
        "used_slots": 450,
        "available_slots": 550,
        "users_per_interface": {...},
        "recommended_interface": "wan1-pppoe-out5",
        "users_on_recommended": 15
    }
}
```

## Ví dụ sử dụng cURL

```bash
# Test kết nối
curl http://localhost/api-mikrotik/test

# Tạo proxy mới
curl -X POST http://localhost/api-mikrotik/create \
  -H "Authorization: Bearer your-secret-api-key-here" \
  -H "Content-Type: application/json" \
  -d '{"interface": "wan1-pppoe-out15"}'

# Lấy danh sách proxy
curl http://localhost/api-mikrotik/list \
  -H "Authorization: Bearer your-secret-api-key-here"

# Xóa proxy
curl -X DELETE http://localhost/api-mikrotik/delete \
  -H "Authorization: Bearer your-secret-api-key-here" \
  -H "Content-Type: application/json" \
  -d '{"username": "proxy_abc123"}'
```

## Cấu trúc thư mục

```
api-mikrotik/
├── app/
│   ├── Config/
│   │   ├── config.php      # Cấu hình chính
│   │   └── helpers.php     # Hàm hỗ trợ
│   ├── Controllers/
│   │   └── ProxyController.php  # Xử lý request
│   └── Library/
│       └── MikroTikAPI.php       # Kết nối RouterOS API
├── storage/
│   └── logs/
├── .htaccess
├── index.php               # Entry point
└── README.md
```

## Yêu cầu

- PHP 7.4+ hoặc 8.x
- MikroTik RouterOS v6.x hoặc v7.x
- Extension PHP: sockets (bắt buộc cho RouterOS API)

## Lưu ý

- API sử dụng RouterOS API (port 8728/8729) - không phải REST API
- Đảm bảo MikroTik đã bật API service: `/ip service print` và `/ip service enable api`
- Nên sử dụng HTTPS trong production để bảo mật
