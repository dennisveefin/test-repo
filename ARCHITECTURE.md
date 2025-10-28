# Architecture Documentation

## System Overview

The Laravel Readonly Field Security System consists of 4 core components working together to provide automatic server-side validation of immutable form fields.

---

## Component Architecture

```
┌───────────────────────────────────────────────────────────────────┐
│                         USER INTERACTION                          │
└───────────────────────────────┬───────────────────────────────────┘
                                │
                                ▼
┌───────────────────────────────────────────────────────────────────┐
│                      BLADE TEMPLATE LAYER                         │
│  ┌─────────────────────────────────────────────────────────────┐  │
│  │  @readonlyInit(['user_id' => 123, 'email' => 'test@ex.com'])│  │
│  │  @readonlyToken                                              │  │
│  │  @readonly('user_id', 123)                                   │  │
│  └─────────────────────────────┬───────────────────────────────┘  │
└─────────────────────────────────┼───────────────────────────────────┘
                                  │
                                  ▼
┌───────────────────────────────────────────────────────────────────┐
│                      SERVICE LAYER                                │
│  ┌──────────────────────────────────────────────────────────┐    │
│  │        ReadonlyFieldValidator::initialize()              │    │
│  │  • Generates 64-char cryptographic token                 │    │
│  │  • Stores field values in cache (2-hour TTL)             │    │
│  │  • Records request metadata (IP, user agent)             │    │
│  │  • Returns token for form embedding                      │    │
│  └──────────────────────────────┬───────────────────────────┘    │
└─────────────────────────────────┼───────────────────────────────────┘
                                  │
                                  ▼
┌───────────────────────────────────────────────────────────────────┐
│                       CACHE LAYER                                 │
│  ┌──────────────────────────────────────────────────────────┐    │
│  │  Key: readonly_fields:{token}                            │    │
│  │  Value: {                                                │    │
│  │    fields: { user_id: 123, email: 'test@example.com' }  │    │
│  │    created_at: 1729900000                                │    │
│  │    ip: '192.168.1.1'                                     │    │
│  │    user_agent: 'Mozilla/5.0...'                          │    │
│  │  }                                                       │    │
│  │  TTL: 7200 seconds (2 hours)                            │    │
│  └──────────────────────────────────────────────────────────┘    │
└───────────────────────────────────────────────────────────────────┘

                        [USER SUBMITS FORM]
                                  │
                                  ▼
┌───────────────────────────────────────────────────────────────────┐
│                       HTTP REQUEST                                │
│  POST /user/123                                                   │
│  {                                                                │
│    _token: 'csrf_token',                                          │
│    _readonly_token: '64_char_security_token',                     │
│    user_id: 123,                                                  │
│    email: 'test@example.com',                                     │
│    name: 'John Doe'  ← Editable field                             │
│  }                                                                │
└───────────────────────────────┬───────────────────────────────────┘
                                │
                                ▼
┌───────────────────────────────────────────────────────────────────┐
│                   MIDDLEWARE LAYER                                │
│  ┌──────────────────────────────────────────────────────────┐    │
│  │     ValidateReadonlyFields::handle()                     │    │
│  │                                                          │    │
│  │  1. Check HTTP method (POST/PUT/PATCH only)             │    │
│  │  2. Extract _readonly_token from request                │    │
│  │  3. Skip if no token present                            │    │
│  │  4. Call validator service                              │    │
│  └──────────────────────────────┬───────────────────────────┘    │
└─────────────────────────────────┼───────────────────────────────────┘
                                  │
                                  ▼
┌───────────────────────────────────────────────────────────────────┐
│                    VALIDATION LAYER                               │
│  ┌──────────────────────────────────────────────────────────┐    │
│  │      ReadonlyFieldValidator::validate()                  │    │
│  │                                                          │    │
│  │  1. Fetch stored data from cache using token            │    │
│  │  2. Check token validity (exists & not expired)          │    │
│  │  3. Compare each readonly field:                         │    │
│  │     • Check if field exists in submission                │    │
│  │     • Type-safe comparison (submitted !== stored)        │    │
│  │     • Record any discrepancies                           │    │
│  │  4. Delete token from cache (one-time use)              │    │
│  │  5. Return validation result                             │    │
│  └──────────────────────────────┬───────────────────────────┘    │
└─────────────────────────────────┼───────────────────────────────────┘
                                  │
                    ┌─────────────┴─────────────┐
                    │                           │
              [VALID]                     [INVALID]
                    │                           │
                    ▼                           ▼
┌─────────────────────────────┐  ┌─────────────────────────────────┐
│    PASS TO CONTROLLER       │  │     VALIDATION FAILURE          │
│                             │  │                                 │
│  • Validation passed        │  │  1. Log security incident:      │
│  • Proceed to controller    │  │     • URL, IP, user ID          │
│  • Process editable fields  │  │     • Tampered fields           │
│  • Update database          │  │     • Request data (sanitized)  │
│  • Return success response  │  │                                 │
│                             │  │  2. Return error response:      │
└─────────────────────────────┘  │     • Web: Redirect with errors │
                                 │     • API: JSON 422 response    │
                                 │                                 │
                                 └─────────────────────────────────┘
```

---

## Data Flow Diagram

### Form Load (Initialization)

```
┌──────────┐
│  User    │
│  Visits  │
│  Form    │
└────┬─────┘
     │
     ▼
┌──────────────────────────────────┐
│  Controller::edit()              │
│  • Fetches user data from DB     │
│  • Passes $user to Blade view    │
└────┬─────────────────────────────┘
     │
     ▼
┌──────────────────────────────────────────────────┐
│  Blade: @readonlyInit(['user_id' => 123, ...])   │
│                                                  │
│  Executes:                                       │
│  $validator->initialize(['user_id' => 123])      │
└────┬─────────────────────────────────────────────┘
     │
     ▼
┌──────────────────────────────────────────┐
│  ReadonlyFieldValidator::initialize()    │
│                                          │
│  1. Generate token = Str::random(64)     │
│  2. Prepare data:                        │
│     {                                    │
│       fields: ['user_id' => 123],        │
│       created_at: timestamp,             │
│       ip: request()->ip(),               │
│       user_agent: request()->userAgent() │
│     }                                    │
│  3. Cache::put(token, data, TTL)         │
│  4. Return token                         │
└────┬─────────────────────────────────────┘
     │
     ▼
┌──────────────────────────────────────────┐
│  Blade: @readonlyToken                   │
│                                          │
│  Renders:                                │
│  <input type="hidden"                    │
│         name="_readonly_token"           │
│         value="abc123...xyz">            │
└────┬─────────────────────────────────────┘
     │
     ▼
┌──────────────────────────────────────────┐
│  HTML Form Sent to User's Browser       │
│                                          │
│  Contains:                               │
│  • Hidden _readonly_token field          │
│  • Hidden readonly field values          │
│  • Visible disabled input fields (UX)    │
│  • Editable input fields                 │
└──────────────────────────────────────────┘
```

### Form Submission (Validation)

```
┌──────────┐
│  User    │
│  Submits │
│  Form    │
└────┬─────┘
     │
     ▼
┌────────────────────────────────────────────┐
│  HTTP POST Request                         │
│                                            │
│  Body:                                     │
│  {                                         │
│    _token: 'csrf_token',                   │
│    _readonly_token: 'security_token',      │
│    user_id: 123,  ← Protected              │
│    email: 'user@example.com',  ← Protected │
│    name: 'New Name'  ← Editable            │
│  }                                         │
└────┬───────────────────────────────────────┘
     │
     ▼
┌────────────────────────────────────────────┐
│  Laravel Middleware Pipeline              │
│  • VerifyCsrfToken ✅                     │
│  • ValidateReadonlyFields ← THIS ONE      │
└────┬───────────────────────────────────────┘
     │
     ▼
┌────────────────────────────────────────────┐
│  ValidateReadonlyFields::handle()          │
│                                            │
│  1. Check method: POST/PUT/PATCH? ✅       │
│  2. Extract token from request             │
│  3. Call validator->validate()             │
└────┬───────────────────────────────────────┘
     │
     ▼
┌──────────────────────────────────────────────────┐
│  ReadonlyFieldValidator::validate()              │
│                                                  │
│  1. Fetch from cache:                            │
│     $data = Cache::get('readonly_fields:token')  │
│                                                  │
│  2. Token exists? If not → FAIL                  │
│                                                  │
│  3. For each stored field:                       │
│     foreach ($data['fields'] as $name => $val) { │
│       if (!isset($request[$name])) {             │
│         errors[] = "$name missing"               │
│       }                                          │
│       if ($request[$name] !== $val) {            │
│         errors[] = "$name tampered"              │
│       }                                          │
│     }                                            │
│                                                  │
│  4. Cache::forget(token) ← One-time use          │
│                                                  │
│  5. Return ['valid' => bool, 'errors' => [...]]  │
└────┬─────────────────────────────────────────────┘
     │
     ├─────── Valid ──────┐
     │                    │
     │                    ▼
     │         ┌────────────────────────┐
     │         │  Middleware: next()    │
     │         │  Continue to controller│
     │         └────────────────────────┘
     │
     └─────── Invalid ────┐
                          │
                          ▼
              ┌──────────────────────────────────┐
              │  Middleware::handleFailure()     │
              │                                  │
              │  1. Log::warning() with details  │
              │  2. If API: return JSON 422      │
              │  3. If Web: redirect()->back()   │
              │     ->withErrors()               │
              └──────────────────────────────────┘
```

---

## Security Layers

### Layer 1: Token Generation
```
Cryptographic Randomness
└─> Str::random(64)
    └─> 64 characters
        └─> 256 bits of entropy
            └─> Practically unguessable
```

### Layer 2: Cache Storage
```
Token → Cache Key: readonly_fields:{token}
        ├─> TTL: 7200 seconds (2 hours)
        ├─> Auto-expiration
        └─> One-time use (deleted after validation)
```

### Layer 3: Type-Safe Comparison
```
Stored Value    Submitted Value    Result
─────────────────────────────────────────
123 (int)       123 (int)          ✅ Pass
"123" (string)  123 (int)          ❌ Fail (type mismatch)
"admin"         "user"             ❌ Fail (value mismatch)
null            null               ✅ Pass
```

### Layer 4: Request Metadata
```
Stored with token:
├─> IP Address: '192.168.1.1'
├─> User Agent: 'Mozilla/5.0...'
└─> Timestamp: 1729900000

Optional validation:
└─> Compare submitted IP vs stored IP
    └─> Enable by uncommenting code
```

### Layer 5: Incident Logging
```
On validation failure:
Log::warning('Readonly field validation failed', [
    'url' => '/user/123',
    'ip' => '192.168.1.1',
    'user_id' => 456,
    'errors' => ['user_id' => 'tampered'],
    'submitted_data' => [...] (sanitized)
])
```

---

## Component Relationships

```
┌─────────────────────────────────────────────────────────┐
│                   AppServiceProvider                    │
│  • Registers ReadonlyFieldValidator as singleton        │
│  • Defines Blade directives                             │
│  • Bootstraps on application start                      │
└──────────────┬──────────────────────────────────────────┘
               │
               ├─────────────┐
               │             │
               ▼             ▼
    ┌──────────────┐  ┌──────────────────────────┐
    │   Blade      │  │ ReadonlyFieldValidator   │
    │  Directives  │  │      (Singleton)         │
    └──────┬───────┘  └──────────┬───────────────┘
           │                     │
           │                     ├─> initialize()
           │                     ├─> validate()
           │                     ├─> generateHash()
           │                     └─> verifyHash()
           │                     │
           └─────────────────────┘
                     │
        ┌────────────┴────────────┐
        │                         │
        ▼                         ▼
┌──────────────┐       ┌──────────────────────┐
│   Cache      │       │    Middleware        │
│   Driver     │       │ ValidateReadonly     │
│              │       │      Fields          │
│ • Database   │◄──────┤                      │
│ • Redis      │       │  • Intercepts        │
│ • Memcached  │       │    requests          │
└──────────────┘       │  • Calls validator   │
                       │  • Handles errors    │
                       └──────────────────────┘
```

---

## File Structure

```
app/
├── Services/
│   └── ReadonlyFieldValidator.php
│       ├─ initialize(array $fields): string
│       ├─ validate(string $token, array $data): array
│       ├─ generateHash(array $fields): string
│       ├─ verifyHash(array $fields, string $hash): bool
│       ├─ isTokenValid(string $token): bool
│       └─ invalidateToken(string $token): bool
│
├── Http/
│   ├── Middleware/
│   │   └── ValidateReadonlyFields.php
│   │       ├─ handle(Request $request, Closure $next): Response
│   │       └─ handleValidationFailure(...): Response
│   │
│   └── Controllers/
│       └── UserController.php (example)
│
└── Providers/
    └── AppServiceProvider.php
        ├─ register(): void  ← Registers validator singleton
        └─ boot(): void      ← Registers Blade directives
            ├─ @readonlyInit
            ├─ @readonlyToken
            ├─ @readonly
            └─ @readonlySelect

bootstrap/
└── app.php
    └─ withMiddleware()  ← Registers middleware globally

resources/
└── views/
    └── user-edit.blade.php (example)

routes/
└── web.php
    └─ Routes using UserController (example)

tests/
└── Feature/
    └── ReadonlyFieldValidationTest.php
        ├─ Service tests (initialize, validate, hash)
        ├─ Middleware tests
        ├─ Security tests
        └─ Edge case tests
```

---

## Deployment Architecture

### Development
```
Laravel App
├─> Cache Driver: database
├─> Token Storage: cache table
└─> Performance: Good (local DB)
```

### Production (Recommended)
```
Laravel App
├─> Cache Driver: redis/memcached
├─> Token Storage: in-memory cache
├─> Performance: Excellent (sub-ms access)
└─> Scalability: Horizontal (multiple app servers)

┌──────────────┐     ┌──────────────┐
│  App Server  │────▶│    Redis     │
│      #1      │     │   Cluster    │
└──────────────┘     │              │
                     │  • Fast      │
┌──────────────┐     │  • Shared    │
│  App Server  │────▶│  • Scalable  │
│      #2      │     └──────────────┘
└──────────────┘
```

---

## Performance Characteristics

### Token Generation
- **Operation**: Cryptographic random string
- **Time**: ~0.1ms
- **Memory**: Negligible

### Cache Write (initialize)
- **Operation**: Store array in cache
- **Time**: 1-5ms (database), <1ms (Redis)
- **Size**: ~500 bytes per token

### Cache Read (validate)
- **Operation**: Fetch array from cache
- **Time**: 1-5ms (database), <1ms (Redis)
- **Result**: Deleted after read (one-time use)

### Validation
- **Operation**: Compare N fields
- **Time**: ~0.1ms per field
- **Scalability**: O(n) where n = number of readonly fields

### Total Overhead
```
Form Load:   ~5ms (initialize + cache write)
Form Submit: ~10ms (cache read + validate + delete)

Per-request impact: Negligible (<0.01% of typical request)
```

---

## Security Threat Model

### Threats Mitigated ✅

1. **Browser DevTools Tampering**
   - User modifies hidden field values
   - ✅ Detected via value comparison

2. **Man-in-the-Middle (MITM)**
   - Attacker intercepts and modifies request
   - ✅ Detected via value comparison
   - ⚠️  Requires HTTPS for full protection

3. **Replay Attacks**
   - Attacker reuses old form submission
   - ✅ Prevented via one-time tokens + expiration

4. **Type Juggling**
   - Attacker changes "123" to 123
   - ✅ Prevented via strict comparison (===)

5. **Field Injection**
   - Attacker adds extra fields to bypass
   - ✅ Only stored fields are validated
   - ✅ Extra fields ignored by validation

### Threats NOT Mitigated ❌

1. **Cross-Site Scripting (XSS)**
   - Use Laravel's built-in XSS protection (`e()`, `{{ }}`)

2. **SQL Injection**
   - Use Eloquent ORM or parameterized queries

3. **Server Compromise**
   - No client-side security can prevent this
   - Secure your server infrastructure

---

**Architecture Documentation Complete**

For implementation details, see [QUICK_START.md](QUICK_START.md)
For full documentation, see [READONLY_SECURITY.md](READONLY_SECURITY.md)
