# Kirim-Chiqim API Setup Guide

## 📋 Overview

Bu Yii2 Advanced Application asosida qurilgan REST API bo'lib, Telegram Mini App uchun moliyaviy tranzaksiyalarni boshqarish tizimi.

## 🔧 Requirements

- PHP 8.0+
- MySQL 8.0+
- Composer
- Telegram Bot Token

## 📦 Installation

### 1. Composer Dependencies

Firebase JWT kutubxonasini o'rnating:

```bash
cd backend
composer require firebase/php-jwt
```

### 2. Database Setup

#### Docker bilan (Tavsiya etiladi)

```bash
docker-compose up -d mysql
```

Database yaratiladi:
- Database: `kirim_chiqim_db`
- User: `kirim_chiqim_db`
- Password: `kirim_chiqim_db`
- Port: `3390` (host), `3306` (container)

#### Manual Setup

MySQL da database yarating:

```sql
CREATE DATABASE kirim_chiqim_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'kirim_chiqim_db'@'localhost' IDENTIFIED BY 'your_password';
GRANT ALL PRIVILEGES ON kirim_chiqim_db.* TO 'kirim_chiqim_db'@'localhost';
FLUSH PRIVILEGES;
```

### 3. Configuration

#### common/config/main-local.php

Database konfiguratsiyasini sozlang:

```php
<?php
return [
    'components' => [
        'db' => [
            'class' => 'yii\db\Connection',
            'dsn' => 'mysql:host=localhost;port=3390;dbname=kirim_chiqim_db',
            'username' => 'kirim_chiqim_db',
            'password' => 'kirim_chiqim_db',
            'charset' => 'utf8mb4',
        ],
    ],
];
```

#### common/config/params-local.php

JWT va Telegram konfiguratsiyasi:

```php
<?php
return [
    'jwtSecret' => 'your-very-secure-secret-key-change-this-in-production',
    'telegramBotToken' => 'YOUR_TELEGRAM_BOT_TOKEN_HERE',
];
```

### 4. Run Migrations

```bash
cd backend
./yii migrate
```

Quyidagi migrationlar ishga tushadi:
1. `m241207_000001_add_telegram_fields_to_user_table` - User jadvaliga Telegram fieldlar
2. `m241207_000002_create_categories_table` - Categories jadvali
3. `m241207_000003_create_transactions_table` - Transactions jadvali
4. `m241207_000004_create_templates_table` - Templates jadvali

### 5. Test Server

```bash
cd backend/frontend/web
php -S localhost:8080
```

API: `http://localhost:8080/api/`

## 🔐 Authentication

### Telegram Bot Token

1. BotFather dan bot yarating: https://t.me/BotFather
2. `/newbot` buyrug'i bilan yangi bot yarating
3. Token oling va `params-local.php` ga qo'shing

### JWT Secret

Production da juda kuchli secret key ishlatishing kerak:

```php
'jwtSecret' => bin2hex(random_bytes(32)),
```

## 📚 API Endpoints

### Authentication

**POST /api/auth/telegram**
```json
{
  "initData": "telegram_init_data_string"
}
```

Response:
```json
{
  "success": true,
  "data": {
    "token": "eyJhbGc...",
    "user": { ... }
  }
}
```

### Categories

- `GET /api/categories` - Barcha kategoriyalar
- `POST /api/categories` - Yangi kategoriya
- `PUT /api/categories/{id}` - Kategoriyani yangilash
- `DELETE /api/categories/{id}` - Kategoriyani o'chirish

### Transactions

- `GET /api/transactions` - Barcha tranzaksiyalar (pagination)
- `GET /api/transactions/search` - Qidirish
- `POST /api/transactions` - Yangi tranzaksiya
- `PUT /api/transactions/{id}` - Tranzaksiyani yangilash
- `DELETE /api/transactions/{id}` - Tranzaksiyani o'chirish

### Templates

- `GET /api/templates` - Barcha shablonlar
- `POST /api/templates` - Yangi shablon
- `PUT /api/templates/{id}` - Shablonni yangilash
- `DELETE /api/templates/{id}` - Shablonni o'chirish

### Statistics

- `GET /api/statistics/dashboard` - Dashboard statistika
- `GET /api/statistics/monthly` - Oylik hisobot
- `GET /api/statistics/categories` - Kategoriyalar statistikasi

## 🏗️ Project Structure

```
backend/
├── common/
│   ├── components/
│   │   ├── JwtHelper.php      # JWT token yaratish/validatsiya
│   │   └── JwtAuth.php         # JWT authentication filter
│   ├── models/
│   │   ├── User.php            # User modeli (Telegram bilan)
│   │   ├── Category.php        # Category modeli
│   │   ├── Transaction.php     # Transaction modeli
│   │   └── Template.php        # Template modeli
│   └── config/
│       ├── main.php
│       ├── params.php          # JWT va Telegram config
│       └── params-local.php    # Local config (gitignore)
├── frontend/
│   ├── controllers/
│   │   ├── BaseApiController.php      # Base API controller
│   │   ├── AuthController.php         # Authentication
│   │   ├── CategoriesController.php   # Categories CRUD
│   │   ├── TransactionsController.php # Transactions CRUD + Search
│   │   ├── TemplatesController.php    # Templates CRUD
│   │   └── StatisticsController.php   # Statistics
│   └── config/
│       └── main.php            # Frontend config (URL routes)
└── console/
    └── migrations/
        ├── m241207_000001_add_telegram_fields_to_user_table.php
        ├── m241207_000002_create_categories_table.php
        ├── m241207_000003_create_transactions_table.php
        └── m241207_000004_create_templates_table.php
```

## 🎯 Features

### ✅ Implemented

1. **Authentication**
   - Telegram Mini App validation
   - JWT token generation
   - Token-based authentication

2. **Categories**
   - CRUD operations
   - UUID primary key
   - Type: income/expense
   - Icon va color support
   - User-specific

3. **Transactions**
   - CRUD operations
   - Advanced search va filters
   - Pagination support
   - Date range filtering
   - Amount validation
   - Category type matching

4. **Templates**
   - Quick transaction templates
   - CRUD operations
   - User-specific

5. **Statistics**
   - Dashboard (monthly)
   - Top categories
   - Spending trends
   - Monthly comparison
   - Yearly report
   - Category breakdown

### 🔒 Security

- CSRF disabled (JWT)
- CORS configured
- JWT token expiry (7 days)
- Telegram signature validation
- User isolation (all queries filtered by user_id)
- SQL injection protection (Yii2 Active Record)
- XSS protection (automatic escaping)

### 📊 Database Schema

#### users
- id, telegram_id, username, first_name, last_name, language_code
- timestamps

#### categories (UUID)
- id (UUID), user_id, name, icon, color, type
- timestamps
- UNIQUE(user_id, name)

#### transactions (UUID)
- id (UUID), user_id, category_id, amount, type, date, note
- timestamps
- Foreign keys with CASCADE/RESTRICT

#### templates (UUID)
- id (UUID), user_id, name, amount, type, category_id, note
- timestamps
- UNIQUE(user_id, name)

## 🧪 Testing

### Manual Testing

**1. Authentication:**

```bash
curl -X POST http://localhost:8080/api/auth/telegram \
  -H "Content-Type: application/json" \
  -d '{"initData":"test_data"}'
```

**2. Get Categories (with token):**

```bash
curl -X GET http://localhost:8080/api/categories \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

**3. Create Category:**

```bash
curl -X POST http://localhost:8080/api/categories \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Ovqat",
    "icon": "🍔",
    "color": "#FF6B6B",
    "type": "expense"
  }'
```

## 📝 Notes

### UUID Generation

Barcha ID'lar UUID v4 formatda avtomatik generatsiya qilinadi:
- Categories: `550e8400-e29b-41d4-a716-446655440000`
- Transactions: Auto-generated
- Templates: Auto-generated

### Date Formats

- Input: ISO 8601 (`2024-12-07T14:30:00Z`)
- Storage: MySQL DATETIME
- Output: ISO 8601

### Amount Format

- Frontend: tiyin (100 = 1 so'm)
- Backend: DECIMAL(15,2) (100.00)

### Timestamps

- Yii2 TimestampBehavior (UNIX timestamp)
- Output: ISO 8601 format

## 🐛 Troubleshooting

### Migration Error

```bash
./yii migrate/fresh
```

### JWT Error

Check `params-local.php`:
```php
'jwtSecret' => 'your-secret-key',
```

### Telegram Validation Fails

Check bot token:
```php
'telegramBotToken' => getenv('TELEGRAM_BOT_TOKEN') ?: '',
```

Yoki `.env` faylda:
```
TELEGRAM_BOT_TOKEN=your_bot_token
```

### CORS Issues

Frontend config `main.php` da CORS headers avtomatik qo'shiladi.

## 🚀 Deployment

### Production Checklist

- [ ] `jwtSecret` ni kuchli qiymatga o'zgartiring
- [ ] `telegramBotToken` ni to'g'ri qiymatga o'zgartiring
- [ ] Database credentials ni production ga o'zgartiring
- [ ] YII_DEBUG=false, YII_ENV=prod
- [ ] HTTPS enable qiling
- [ ] `.htaccess` faylni tekshiring

### Docker Deployment

```bash
docker-compose up -d
```

All services:
- frontend: http://localhost:20090
- backend: http://localhost:21090
- mysql: localhost:3390

## 📖 API Documentation

To'liq API documentation: `/frontend/apiStructure.md`

## ⚡ Performance

- Database indexes:
  - user_id
  - category_id
  - date
  - type
  - composite (user_id, date)

- Caching:
  - Categories (frontend)
  - Dashboard stats (1 hour)

## 🔄 Next Steps

1. Frontend integration
2. Real-time updates (WebSocket)
3. Export/Import (Excel, CSV)
4. Recurring transactions
5. Multi-currency support
6. Budget limits
7. Notifications

---

Created with ❤️ using Yii2 Framework
