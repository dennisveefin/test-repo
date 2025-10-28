<?php

namespace App\Http\Middleware;

use App\Services\ReadonlyFieldValidator;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateReadonlyFields
{
    /**
     * The readonly field validator instance
     */
    protected ReadonlyFieldValidator $validator;

    /**
     * Create a new middleware instance
     */
    public function __construct(ReadonlyFieldValidator $validator)
    {
        $this->validator = $validator;
    }

    /**
     * Handle an incoming request
     *
     * @param \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response) $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Only validate for state-changing HTTP methods
        if (!in_array($request->method(), ['POST', 'PUT', 'PATCH'])) {
            return $next($request);
        }

        // Check if the request contains a readonly token
        $token = $request->input('_readonly_token');

        // If no token is present, skip validation (form doesn't use readonly fields)
        if (!$token) {
            return $next($request);
        }

        // Validate the readonly fields
        $result = $this->validator->validate($token, $request->all());

        if (!$result['valid']) {
            return $this->handleValidationFailure($request, $result['errors']);
        }

        return $next($request);
    }

    /**
     * Handle validation failure
     *
     * @param Request $request
     * @param array $errors
     * @return Response
     */
    protected function handleValidationFailure(Request $request, array $errors): Response
    {
        // Log security incident
        logger()->warning('Readonly field validation failed', [
            'url' => $request->fullUrl(),
            'ip' => $request->ip(),
            'user_id' => auth()->id(),
            'errors' => $errors,
            'submitted_data' => $request->except(['password', 'password_confirmation', '_token']),
        ]);

        // For API requests, return JSON response
        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Security validation failed. One or more readonly fields have been tampered with.',
                'errors' => $errors,
            ], 422);
        }

        // For web requests, redirect back with errors
        return redirect()
            ->back()
            ->withInput($request->except(['_readonly_token', 'password', 'password_confirmation']))
            ->withErrors($errors)
            ->with('error', 'Security validation failed. Please refresh the form and try again.');
    }
}
