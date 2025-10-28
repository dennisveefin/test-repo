<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Readonly Validation</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            margin-bottom: 20px;
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        .alert-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        .alert-danger {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input, button {
            padding: 10px;
            width: 100%;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        button {
            background: #007bff;
            color: white;
            border: none;
            cursor: pointer;
            margin-top: 10px;
        }
        button:hover {
            background: #0056b3;
        }
        .tamper-button {
            background: #dc3545;
            margin-top: 5px;
        }
        .tamper-button:hover {
            background: #c82333;
        }
        .info {
            background: #e7f3ff;
            border: 1px solid #b3d9ff;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        code {
            background: #f4f4f4;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔒 Test Readonly Field Validation</h1>

        @if(session('success'))
            <div class="alert alert-success">
                ✅ {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger">
                ❌ {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">
                <strong>Validation Failed!</strong>
                <ul style="margin-top: 10px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="info">
            <strong>How to test:</strong>
            <ol>
                <li>Submit the form normally - it should succeed</li>
                <li>Click "Tamper with Email" to change the readonly field</li>
                <li>Submit the form - it should be rejected with a validation error</li>
            </ol>
        </div>

        {{-- Initialize readonly fields --}}
        @readonlyInit([
            'user_id' => $user->id,
            'email' => $user->email,
        ])

        <form action="{{ route('test.validation.submit') }}" method="POST" id="testForm">
            @csrf

            {{-- Embed the readonly security token --}}
            @readonlyToken

            <div class="form-group">
                <label>User ID (Readonly - Protected)</label>
                @readonly('user_id', $user->id)
            </div>

            <div class="form-group">
                <label>Email (Readonly - Protected)</label>
                @readonly('email', $user->email)
            </div>

            <div class="form-group">
                <label>Name (Editable)</label>
                <input type="text" name="name" value="{{ $user->name }}" required>
            </div>

            <button type="submit">Submit Form (Should Succeed)</button>
            <button type="button" class="tamper-button" onclick="tamperWithEmail()">
                Tamper with Email (Should Fail)
            </button>
        </form>

        <div style="margin-top: 30px; padding: 15px; background: #f8f9fa; border-radius: 4px;">
            <strong>Debug Info:</strong><br>
            User ID: <code>{{ $user->id }}</code><br>
            Email: <code>{{ $user->email }}</code><br>
            Name: <code>{{ $user->name }}</code>
        </div>
    </div>

    <script>
        function tamperWithEmail() {
            const emailInput = document.querySelector('input[name="email"]');
            if (emailInput) {
                emailInput.value = 'hacked@malicious.com';
                alert('Email field tampered! Now submit the form - it should be rejected.');
            }
        }
    </script>
</body>
</html>
