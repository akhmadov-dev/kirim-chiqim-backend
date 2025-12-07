# Firebase JWT Installation

## Quick Install

```bash
cd backend
composer require firebase/php-jwt
```

## Yoki manual ravishda composer.json ga qo'shing:

```json
{
    "require": {
        "php": ">=8.0.0",
        "yiisoft/yii2": "~2.0.45",
        "firebase/php-jwt": "^6.10"
    }
}
```

Keyin:

```bash
composer update
```

## Verify Installation

```bash
composer show firebase/php-jwt
```

Output:
```
name     : firebase/php-jwt
descrip. : A simple library to encode and decode JSON Web Tokens (JWT) in PHP. Should conform to the current spec.
versions : * v6.10.0
```

## Usage in Yii2

```php
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

// Encode
$token = JWT::encode($payload, $secret, 'HS256');

// Decode
$decoded = JWT::decode($token, new Key($secret, 'HS256'));
```

## Already Implemented

Bu kutubxona quyidagi fayllarda ishlatilgan:

1. `common/components/JwtHelper.php`
   - `generateToken()` - JWT yaratish
   - `decodeToken()` - JWT validatsiya qilish

2. `common/components/JwtAuth.php`
   - JWT authentication filter

3. All API controllers (except AuthController)
   - JWT authentication required

## Testing

```bash
php -r "require 'vendor/autoload.php'; use Firebase\JWT\JWT; echo 'Firebase JWT OK';"
```
