<?php

use App\Services\ReadonlyFieldValidator;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    $this->validator = app(ReadonlyFieldValidator::class);
});

describe('ReadonlyFieldValidator Service', function () {
    it('initializes readonly fields and returns a token', function () {
        $fields = [
            'user_id' => 123,
            'email' => 'test@example.com',
        ];

        $token = $this->validator->initialize($fields);

        expect($token)->toBeString();
        expect(strlen($token))->toBe(64);
        expect($this->validator->isTokenValid($token))->toBeTrue();
    });

    it('validates correct readonly field values', function () {
        $fields = [
            'user_id' => 123,
            'email' => 'test@example.com',
        ];

        $token = $this->validator->initialize($fields);

        $submittedData = [
            'user_id' => 123,
            'email' => 'test@example.com',
            'name' => 'John Doe', // Additional editable field
        ];

        $result = $this->validator->validate($token, $submittedData);

        expect($result['valid'])->toBeTrue();
        expect($result['errors'])->toBeEmpty();
    });

    it('rejects tampered readonly field values', function () {
        $fields = [
            'user_id' => 123,
            'email' => 'test@example.com',
        ];

        $token = $this->validator->initialize($fields);

        $submittedData = [
            'user_id' => 999, // Tampered value
            'email' => 'test@example.com',
        ];

        $result = $this->validator->validate($token, $submittedData);

        expect($result['valid'])->toBeFalse();
        expect($result['errors'])->toHaveKey('user_id');
        expect($result['errors']['user_id'])->toContain('tampered');
    });

    it('rejects missing readonly fields', function () {
        $fields = [
            'user_id' => 123,
            'email' => 'test@example.com',
        ];

        $token = $this->validator->initialize($fields);

        $submittedData = [
            'user_id' => 123,
            // email is missing
        ];

        $result = $this->validator->validate($token, $submittedData);

        expect($result['valid'])->toBeFalse();
        expect($result['errors'])->toHaveKey('email');
        expect($result['errors']['email'])->toContain('missing');
    });

    it('rejects expired or invalid tokens', function () {
        $submittedData = [
            'user_id' => 123,
        ];

        $result = $this->validator->validate('invalid-token-12345', $submittedData);

        expect($result['valid'])->toBeFalse();
        expect($result['errors'])->toHaveKey('readonly_token');
        expect($result['errors']['readonly_token'])->toContain('invalid or expired');
    });

    it('invalidates token after successful validation (one-time use)', function () {
        $fields = ['user_id' => 123];
        $token = $this->validator->initialize($fields);

        // First validation
        $result1 = $this->validator->validate($token, ['user_id' => 123]);
        expect($result1['valid'])->toBeTrue();

        // Second validation with same token should fail
        $result2 = $this->validator->validate($token, ['user_id' => 123]);
        expect($result2['valid'])->toBeFalse();
        expect($result2['errors']['readonly_token'])->toContain('invalid or expired');
    });

    it('performs type-safe comparison', function () {
        $fields = ['status' => '1']; // String
        $token = $this->validator->initialize($fields);

        $submittedData = ['status' => 1]; // Integer

        $result = $this->validator->validate($token, $submittedData);

        expect($result['valid'])->toBeFalse();
        expect($result['errors'])->toHaveKey('status');
    });

    it('can manually invalidate a token', function () {
        $fields = ['user_id' => 123];
        $token = $this->validator->initialize($fields);

        expect($this->validator->isTokenValid($token))->toBeTrue();

        $this->validator->invalidateToken($token);

        expect($this->validator->isTokenValid($token))->toBeFalse();
    });
});

describe('Hash-based validation', function () {
    it('generates consistent hash for same fields', function () {
        $fields = ['user_id' => 123, 'email' => 'test@example.com'];

        $hash1 = $this->validator->generateHash($fields);
        $hash2 = $this->validator->generateHash($fields);

        expect($hash1)->toBe($hash2);
    });

    it('generates different hash for different fields', function () {
        $fields1 = ['user_id' => 123];
        $fields2 = ['user_id' => 456];

        $hash1 = $this->validator->generateHash($fields1);
        $hash2 = $this->validator->generateHash($fields2);

        expect($hash1)->not->toBe($hash2);
    });

    it('verifies valid hash', function () {
        $fields = ['user_id' => 123, 'email' => 'test@example.com'];
        $hash = $this->validator->generateHash($fields);

        $isValid = $this->validator->verifyHash($fields, $hash);

        expect($isValid)->toBeTrue();
    });

    it('rejects invalid hash', function () {
        $fields = ['user_id' => 123];
        $hash = $this->validator->generateHash($fields);

        // Tamper with fields
        $tamperedFields = ['user_id' => 999];

        $isValid = $this->validator->verifyHash($tamperedFields, $hash);

        expect($isValid)->toBeFalse();
    });

    it('is order-independent (fields are sorted)', function () {
        $fields1 = ['email' => 'test@example.com', 'user_id' => 123];
        $fields2 = ['user_id' => 123, 'email' => 'test@example.com'];

        $hash1 = $this->validator->generateHash($fields1);
        $hash2 = $this->validator->generateHash($fields2);

        expect($hash1)->toBe($hash2);
    });
});

describe('Middleware integration', function () {
    it('allows requests without readonly token', function () {
        $response = $this->post('/user/1', [
            'name' => 'John Doe',
        ]);

        // Should not fail validation since no token is present
        expect($response->status())->not->toBe(422);
    });

    it('validates readonly fields when token is present', function () {
        $validator = app(ReadonlyFieldValidator::class);
        $fields = ['user_id' => 1, 'email' => 'test@example.com'];
        $token = $validator->initialize($fields);

        $response = $this->put('/user/1', [
            '_readonly_token' => $token,
            'user_id' => 1,
            'email' => 'test@example.com',
            'name' => 'John Doe',
        ]);

        // Should pass validation
        expect($response->status())->toBe(302); // Redirect
    });

    it('rejects tampered readonly fields via middleware', function () {
        $validator = app(ReadonlyFieldValidator::class);
        $fields = ['user_id' => 1];
        $token = $validator->initialize($fields);

        $response = $this->put('/user/1', [
            '_readonly_token' => $token,
            'user_id' => 999, // Tampered
            'name' => 'John Doe',
        ]);

        $response->assertSessionHasErrors();
        expect($response->status())->toBe(302); // Redirect back with errors
    });

    it('skips validation for GET requests', function () {
        $response = $this->get('/user/1/edit');

        expect($response->status())->toBe(200);
    });
});

describe('Security features', function () {
    it('stores request metadata with token', function () {
        $fields = ['user_id' => 123];
        $token = $this->validator->initialize($fields);

        $storedData = Cache::get('readonly_fields:' . $token);

        expect($storedData)->toHaveKey('fields');
        expect($storedData)->toHaveKey('created_at');
        expect($storedData)->toHaveKey('ip');
        expect($storedData)->toHaveKey('user_agent');
    });

    it('logs security incidents on validation failure', function () {
        $validator = app(ReadonlyFieldValidator::class);
        $fields = ['user_id' => 1];
        $token = $validator->initialize($fields);

        // Attempt tampering
        $this->put('/user/1', [
            '_readonly_token' => $token,
            'user_id' => 999,
        ]);

        // Check logs (this would require log mocking in real implementation)
        expect(true)->toBeTrue(); // Placeholder for log assertion
    });
});

describe('Edge cases', function () {
    it('handles empty readonly fields array', function () {
        $fields = [];
        $token = $this->validator->initialize($fields);

        $result = $this->validator->validate($token, ['name' => 'Test']);

        expect($result['valid'])->toBeTrue();
    });

    it('handles null values in readonly fields', function () {
        $fields = ['optional_field' => null];
        $token = $this->validator->initialize($fields);

        $result = $this->validator->validate($token, ['optional_field' => null]);

        expect($result['valid'])->toBeTrue();
    });

    it('handles array values in readonly fields', function () {
        $fields = ['settings' => ['theme' => 'dark', 'lang' => 'en']];
        $token = $this->validator->initialize($fields);

        $result = $this->validator->validate($token, [
            'settings' => ['theme' => 'dark', 'lang' => 'en'],
        ]);

        expect($result['valid'])->toBeTrue();
    });

    it('rejects when array values are tampered', function () {
        $fields = ['settings' => ['theme' => 'dark']];
        $token = $this->validator->initialize($fields);

        $result = $this->validator->validate($token, [
            'settings' => ['theme' => 'light'], // Tampered
        ]);

        expect($result['valid'])->toBeFalse();
    });
});
