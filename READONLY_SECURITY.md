# Laravel Readonly Field Security System

A production-ready Laravel security system that validates readonly form fields server-side to prevent tampering through browser DevTools or man-in-the-middle attacks.

## Table of Contents

- [Overview](#overview)
- [Features](#features)
- [Installation](#installation)
- [Usage Guide](#usage-guide)
- [Security Architecture](#security-architecture)
- [API Documentation](#api-documentation)
- [Testing](#testing)
- [Advanced Usage](#advanced-usage)
- [Troubleshooting](#troubleshooting)

---

## Overview

This security system protects critical form fields that should remain immutable during user submission, such as:
- User IDs
- Email addresses (when email changes require separate verification)
- User roles/permissions
- Account creation dates
- Financial amounts in invoices
- Any data that should not be modified by the client

### How It Works

1. **Form Load**: Server stores readonly field values in cache with a unique token
2. **Form Submission**: Middleware intercepts POST/PUT/PATCH requests
3. **Validation**: Server compares submitted values against stored values
4. **Result**: Any tampering results in automatic rejection

---

## Features

- **Token-based validation** - Cryptographically secure tokens with 2-hour expiration
- **Hash-based validation** - Alternative stateless approach using HMAC
- **Automatic middleware** - Global protection for all forms
- **Custom Blade directives** - Easy integration with `@readonly` syntax
- **Multi-field support** - Protect multiple fields in a single form
- **Type-safe comparison** - Strict equality checking prevents type juggling attacks
- **Session logging** - Security incidents logged with IP and user context
- **API support** - Works for both web forms and JSON API endpoints
- **Zero client-side dependency** - 100% server-side validation

---

## Installation

### Prerequisites

- Laravel 12.x (compatible with Laravel 11+)
- PHP 8.2+
- Configured cache driver (database, redis, memcached, etc.)

### Step 1: Files Already Installed

This package includes the following components:

```
app/
├── Services/
│   └── ReadonlyFieldValidator.php
├── Http/
│   ├── Controllers/
│   │   └── UserController.php
│   └── Middleware/
│       └── ValidateReadonlyFields.php
└── Providers/
    └── AppServiceProvider.php (modified)

bootstrap/
└── app.php (middleware registered)

resources/
└── views/
    └── user-edit.blade.php (example)

routes/
└── web.php (example routes)
```

### Step 2: Run Migrations

Ensure your cache table exists:

```bash
php artisan migrate
```

### Step 3: Configure Cache

Update your `.env` file:

```env
CACHE_STORE=database
# Or use redis for better performance
# CACHE_STORE=redis
```

### Step 4: Clear Cache (if needed)

```bash
php artisan config:clear
php artisan cache:clear
php artisan view:clear
```

---

## Usage Guide

### Basic Example

#### 1. In Your Blade Template

```blade
{{-- Initialize readonly fields --}}
@readonlyInit([
    'user_id' => $user->id,
    'email' => $user->email,
    'role' => $user->role
])

<form method="POST" action="{{ route('user.update', $user->id) }}">
    @csrf
    @method('PUT')

    {{-- Embed security token --}}
    @readonlyToken

    {{-- Readonly text field --}}
    <label>User ID (Protected)</label>
    @readonly('user_id', $user->id)

    {{-- Readonly email field --}}
    <label>Email (Protected)</label>
    @readonly('email', $user->email)

    {{-- Readonly select dropdown --}}
    <label>Role (Protected)</label>
    @readonlySelect(['role', ['admin' => 'Administrator', 'user' => 'User'], $user->role])

    {{-- Editable field --}}
    <label>Name (Editable)</label>
    <input type="text" name="name" value="{{ $user->name }}">

    <button type="submit">Save</button>
</form>
```

#### 2. In Your Controller

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class UserController extends Controller
{
    public function update(Request $request, int $id)
    {
        // Readonly fields already validated by middleware
        // Just validate your editable fields
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        // Update database
        // User::findOrFail($id)->update($validated);

        return redirect()->back()->with('success', 'Updated!');
    }
}
```

---

## Security Architecture

### Token-Based Validation (Default)

```
┌─────────────┐
│ Form Load   │
├─────────────┤
│ 1. Generate │──────┐
│    Token    │      │
│             │      ▼
│ 2. Store    │   ┌──────────┐
│    Values   │──▶│  Cache   │
│    in Cache │   │ (2 hours)│
└─────────────┘   └──────────┘
       │
       │ Token embedded in form
       ▼
┌─────────────┐
│ Form Submit │
├─────────────┤
│ 3. Extract  │
│    Token    │
│             │
│ 4. Compare  │──────┐
│    Values   │      │
└─────────────┘      │
       │             ▼
       │      ┌──────────┐
       │      │ Validate │
       │      │  Match?  │
       │      └────┬─────┘
       │           │
       │    ┌──────┴──────┐
       │    │             │
       ▼    ▼             ▼
    ✅ Pass          ❌ Reject
```

### Security Features

1. **Cryptographically Secure Tokens**
   - 64-character random strings using `Str::random()`
   - Unpredictable and unique per form load

2. **Time-Limited Tokens**
   - 2-hour expiration (configurable)
   - Prevents replay attacks

3. **One-Time Use**
   - Token deleted after validation
   - Cannot be reused

4. **Type-Safe Comparison**
   - Uses strict equality (`!==`)
   - Prevents type juggling vulnerabilities

5. **Request Metadata Logging**
   - IP address tracking
   - User agent logging
   - User ID association

6. **Optional Enhanced Security**
   - IP validation (commented out by default)
   - User agent validation

---

## API Documentation

### Blade Directives

#### `@readonlyInit($fields)`

Initializes readonly field protection and generates a security token.

**Parameters:**
- `$fields` (array): Associative array of field names and values

**Example:**
```blade
@readonlyInit([
    'user_id' => 123,
    'email' => 'user@example.com'
])
```

#### `@readonlyToken`

Embeds the security token as a hidden input field.

**Example:**
```blade
<form method="POST">
    @csrf
    @readonlyToken
    <!-- form fields -->
</form>
```

#### `@readonly($name, $value)`

Creates a readonly text input field with hidden input for submission.

**Parameters:**
- `$name` (string): Field name
- `$value` (mixed): Field value

**Renders:**
```html
<input type="hidden" name="user_id" value="123">
<input type="text" value="123" readonly class="readonly-field" disabled>
```

#### `@readonlySelect([$name, $options, $selected])`

Creates a readonly select dropdown.

**Parameters:**
- `$name` (string): Field name
- `$options` (array): Associative array of options
- `$selected` (mixed): Selected value

**Example:**
```blade
@readonlySelect([
    'status',
    ['active' => 'Active', 'inactive' => 'Inactive'],
    'active'
])
```

---

### Service Class Methods

#### `ReadonlyFieldValidator::initialize(array $fields): string`

Stores readonly fields and returns a token.

```php
$validator = app(\App\Services\ReadonlyFieldValidator::class);
$token = $validator->initialize([
    'user_id' => 123,
    'role' => 'admin'
]);
```

#### `ReadonlyFieldValidator::validate(string $token, array $data): array`

Validates submitted data against stored values.

```php
$result = $validator->validate($token, $request->all());

if (!$result['valid']) {
    // Handle errors in $result['errors']
}
```

**Returns:**
```php
[
    'valid' => true|false,
    'errors' => [
        'field_name' => 'Error message',
        // ...
    ]
]
```

#### `ReadonlyFieldValidator::generateHash(array $fields): string`

Alternative stateless validation using HMAC.

```php
$hash = $validator->generateHash(['user_id' => 123]);
// Embed $hash in form
```

#### `ReadonlyFieldValidator::verifyHash(array $fields, string $hash): bool`

Verifies hash-based validation.

```php
$isValid = $validator->verifyHash(
    ['user_id' => $request->user_id],
    $request->_readonly_hash
);
```

---

## Testing

### Running Tests

```bash
php artisan test
```

### Example Pest Tests

Tests are located in `tests/Feature/ReadonlyFieldValidationTest.php`:

```php
it('rejects tampered readonly fields', function () {
    // Test implementation
});

it('allows valid submissions', function () {
    // Test implementation
});

it('handles expired tokens', function () {
    // Test implementation
});
```

### Manual Testing

1. Start your Laravel server:
```bash
php artisan serve
```

2. Visit the demo form:
```
http://localhost:8000/user/1/edit
```

3. Try tampering with readonly fields using browser DevTools:
   - Inspect the hidden input fields
   - Change values for `user_id`, `email`, or `role`
   - Submit the form
   - Observe validation rejection

---

## Advanced Usage

### Manual Validation in Controller

If you need custom validation logic:

```php
public function update(Request $request)
{
    $validator = app(\App\Services\ReadonlyFieldValidator::class);

    $token = $request->input('_readonly_token');
    $result = $validator->validate($token, $request->all());

    if (!$result['valid']) {
        return redirect()
            ->back()
            ->withErrors($result['errors']);
    }

    // Process update
}
```

### Hash-Based Validation (Stateless)

For environments where cache is unreliable:

```blade
@php
    $validator = app(\App\Services\ReadonlyFieldValidator::class);
    $readonlyFields = ['user_id' => $user->id];
    $hash = $validator->generateHash($readonlyFields);
@endphp

<form method="POST">
    @csrf
    <input type="hidden" name="_readonly_hash" value="{{ $hash }}">
    <input type="hidden" name="user_id" value="{{ $user->id }}">
    <!-- other fields -->
</form>
```

In controller:

```php
$validator = app(\App\Services\ReadonlyFieldValidator::class);
$fields = ['user_id' => $request->user_id];

if (!$validator->verifyHash($fields, $request->_readonly_hash)) {
    abort(422, 'Validation failed');
}
```

### Excluding Specific Routes from Middleware

Edit `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->append(\App\Http\Middleware\ValidateReadonlyFields::class)
        ->except([
            'api/public/*',
            'webhooks/*'
        ]);
})
```

### Custom Token Expiration

Edit `app/Services/ReadonlyFieldValidator.php`:

```php
private const TOKEN_TTL = 3600; // 1 hour instead of 2
```

### IP Address Validation

Uncomment in `app/Services/ReadonlyFieldValidator.php` line 52-57:

```php
if ($storedData['ip'] !== request()->ip()) {
    return [
        'valid' => false,
        'errors' => ['readonly_security' => 'IP address mismatch detected.'],
    ];
}
```

---

## Troubleshooting

### Issue: "Security token is invalid or expired"

**Causes:**
- Token expired (2-hour limit)
- Cache was cleared
- User refreshed form multiple times

**Solutions:**
1. Increase `TOKEN_TTL` in `ReadonlyFieldValidator.php`
2. Use hash-based validation instead
3. Add user-friendly message to refresh form

### Issue: Validation not triggering

**Checks:**
1. Ensure middleware is registered in `bootstrap/app.php`
2. Verify `@readonlyToken` is in form
3. Check request method is POST/PUT/PATCH
4. Clear config cache: `php artisan config:clear`

### Issue: Cache driver errors

**Solutions:**
1. Verify cache table exists: `php artisan migrate`
2. Check `.env` cache configuration
3. Test cache: `php artisan tinker` → `Cache::put('test', 'value', 60);`

### Issue: Blade directives not working

**Solutions:**
1. Clear view cache: `php artisan view:clear`
2. Verify `AppServiceProvider` is properly registered
3. Check for syntax errors in directive definitions

---

## Best Practices

1. **Always use readonly validation for:**
   - User identification fields (IDs, UUIDs)
   - Authorization-related fields (roles, permissions)
   - Financial data (amounts, account numbers)
   - Timestamps (created_at, verified_at)
   - Any data that determines access control

2. **Performance optimization:**
   - Use Redis/Memcached for high-traffic applications
   - Consider hash-based validation for stateless environments
   - Monitor token expiration rates

3. **Security hardening:**
   - Enable IP validation for sensitive forms
   - Log all validation failures for monitoring
   - Implement rate limiting on form submissions
   - Use HTTPS to prevent MITM attacks

4. **User experience:**
   - Provide clear error messages
   - Style readonly fields distinctly
   - Add tooltips explaining field protection
   - Allow form refresh on token expiration

---

## License

This code is provided as-is for demonstration and educational purposes.

---

## Demo URLs

After running `php artisan serve`:

- **Demo Form**: http://localhost:8000/user/1/edit
- **API Endpoint**: PUT http://localhost:8000/api/user/1

---

## Security Contact

For security vulnerabilities, please review the security features and test thoroughly in your environment before production deployment.

---

**Built with Laravel 12** | **Security-First Design** | **Production-Ready**
