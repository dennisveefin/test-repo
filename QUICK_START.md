# Quick Start Guide: Readonly Field Security

Get up and running in 5 minutes!

---

## Step 1: Verify Installation ✅

All files are already installed. Just run:

```bash
php artisan migrate
php artisan config:clear
php artisan view:clear
```

---

## Step 2: Test the Demo 🚀

Start your server:

```bash
php artisan serve
```

Visit the demo form:

```
http://localhost:8000/user/1/edit
```

---

## Step 3: Try Tampering 🔒

1. Open the form in your browser
2. Press **F12** to open DevTools
3. Go to the **Elements** tab
4. Find the hidden input with `name="user_id"`
5. Change its value from `1` to `999`
6. Submit the form
7. **Watch it get rejected!** ✅

---

## Step 4: Use in Your Forms 📝

### Blade Template

```blade
{{-- Initialize readonly fields at the top --}}
@readonlyInit([
    'user_id' => $user->id,
    'email' => $user->email,
    'role' => $user->role
])

<form method="POST" action="{{ route('your.route') }}">
    @csrf

    {{-- Add the security token --}}
    @readonlyToken

    {{-- Protected field --}}
    <label>User ID (Cannot be changed)</label>
    @readonly('user_id', $user->id)

    {{-- Editable field --}}
    <label>Name (Can be changed)</label>
    <input type="text" name="name" value="{{ $user->name }}">

    <button type="submit">Save</button>
</form>
```

### Controller (No Changes Needed!)

```php
public function update(Request $request, $id)
{
    // Middleware automatically validates readonly fields
    // Just validate your editable fields

    $validated = $request->validate([
        'name' => 'required|string|max:255',
    ]);

    // Save to database
    User::findOrFail($id)->update($validated);

    return redirect()->back()->with('success', 'Updated!');
}
```

**That's it!** The middleware handles everything automatically.

---

## Available Blade Directives

### 1. `@readonlyInit(array)`
Initialize readonly fields at the top of your form:

```blade
@readonlyInit([
    'user_id' => 123,
    'email' => 'user@example.com'
])
```

### 2. `@readonlyToken`
Add this inside your form (after `@csrf`):

```blade
<form method="POST">
    @csrf
    @readonlyToken
    <!-- fields -->
</form>
```

### 3. `@readonly('name', value)`
Create a readonly text input:

```blade
@readonly('user_id', $user->id)
```

Renders as:
- A hidden input (submitted value)
- A disabled text input (visible to user)

### 4. `@readonlySelect(['name', options, selected])`
Create a readonly dropdown:

```blade
@readonlySelect([
    'role',
    ['admin' => 'Administrator', 'user' => 'User'],
    $user->role
])
```

---

## Error Handling

If validation fails, users will see:

**Web Forms**: Redirected back with error messages
```blade
@if(session('error'))
    <div class="alert alert-error">{{ session('error') }}</div>
@endif

@if($errors->any())
    <ul>
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif
```

**API Requests**: JSON response with 422 status
```json
{
    "message": "Security validation failed...",
    "errors": {
        "user_id": "Readonly field 'user_id' has been tampered with."
    }
}
```

---

## Common Use Cases

### 1. Protect User IDs
```blade
@readonlyInit(['user_id' => auth()->id()])
@readonly('user_id', auth()->id())
```

### 2. Protect Email (if verified)
```blade
@readonlyInit(['email' => $user->email])
@readonly('email', $user->email)
```

### 3. Protect Roles/Permissions
```blade
@readonlyInit(['role' => $user->role])
@readonlySelect(['role', ['admin' => 'Admin', 'user' => 'User'], $user->role])
```

### 4. Protect Financial Data
```blade
@readonlyInit(['invoice_total' => $invoice->total, 'tax' => $invoice->tax])
@readonly('invoice_total', $invoice->total)
@readonly('tax', $invoice->tax)
```

### 5. Multiple Fields at Once
```blade
@readonlyInit([
    'user_id' => $user->id,
    'email' => $user->email,
    'role' => $user->role,
    'created_at' => $user->created_at,
    'verified' => $user->email_verified_at ? 'yes' : 'no'
])

@readonly('user_id', $user->id)
@readonly('email', $user->email)
@readonly('created_at', $user->created_at)
{{-- etc... --}}
```

---

## Testing Your Implementation

Run the test suite:

```bash
php artisan test
```

Run specific tests:

```bash
php artisan test --filter ReadonlyFieldValidation
```

---

## Configuration

### Change Token Expiration

Edit [app/Services/ReadonlyFieldValidator.php](app/Services/ReadonlyFieldValidator.php):

```php
private const TOKEN_TTL = 7200; // 2 hours (default)
// Change to:
private const TOKEN_TTL = 3600; // 1 hour
```

### Use Redis for Better Performance

Update `.env`:

```env
CACHE_STORE=redis
```

### Exclude Routes from Validation

Edit [bootstrap/app.php](bootstrap/app.php):

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->append(\App\Http\Middleware\ValidateReadonlyFields::class)
        ->except(['api/public/*', 'webhooks/*']);
})
```

---

## Troubleshooting

### Problem: "Token expired"
**Solution**: Increase `TOKEN_TTL` or ask users to refresh the form

### Problem: Validation not working
**Solution**: Run `php artisan config:clear && php artisan view:clear`

### Problem: Middleware not loading
**Solution**: Check [bootstrap/app.php](bootstrap/app.php) has the middleware registered

---

## What Gets Protected?

This system protects against:

- ✅ Browser DevTools tampering
- ✅ Man-in-the-middle attacks
- ✅ Automated bot attacks
- ✅ Type juggling exploits
- ✅ Replay attacks
- ✅ Field injection attacks

---

## Production Checklist

Before deploying:

- [ ] Run `php artisan test` (all tests pass)
- [ ] Configure Redis/Memcached for cache
- [ ] Enable HTTPS
- [ ] Test with real user data
- [ ] Monitor logs for security incidents
- [ ] Add rate limiting to forms
- [ ] Review [READONLY_SECURITY.md](READONLY_SECURITY.md) for best practices

---

## Need Help?

- **Full Documentation**: [READONLY_SECURITY.md](READONLY_SECURITY.md)
- **Implementation Details**: [IMPLEMENTATION_SUMMARY.md](IMPLEMENTATION_SUMMARY.md)
- **Example Code**: [app/Http/Controllers/UserController.php](app/Http/Controllers/UserController.php)
- **Example Form**: [resources/views/user-edit.blade.php](resources/views/user-edit.blade.php)

---

## Next Steps

1. ✅ Test the demo form
2. ✅ Add `@readonly` directives to your existing forms
3. ✅ Run tests to verify functionality
4. ✅ Deploy to production

---

**You're all set! 🎉**

The system is production-ready and will automatically protect your readonly fields.
