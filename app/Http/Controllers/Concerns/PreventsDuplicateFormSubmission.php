<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

trait PreventsDuplicateFormSubmission
{
    private const CREATE_TOKEN_SESSION_KEY = '_create_form_tokens';

    private const MAX_CREATE_TOKENS = 20;

    /**
     * Menerbitkan token idempotensi sekali pakai berbasis session untuk form create.
     */
    protected function issueCreateFormToken(Request $request, string $scope): string
    {
        $token = Str::random(40);
        $tokens = $request->session()->get(self::CREATE_TOKEN_SESSION_KEY, []);
        $tokens[$token] = $scope;

        if (count($tokens) > self::MAX_CREATE_TOKENS) {
            $tokens = array_slice($tokens, -self::MAX_CREATE_TOKENS, null, true);
        }

        $request->session()->put(self::CREATE_TOKEN_SESSION_KEY, $tokens);

        return $token;
    }

    /**
     * Memeriksa apakah pengiriman form create memakai token yang sudah terpakai (duplikat/back-resubmit).
     * Request tanpa _create_token tetap diizinkan demi kompatibilitas pengujian langsung.
     */
    protected function isDuplicateCreateFormSubmission(Request $request, string $scope): bool
    {
        if (! $request->filled('_create_token')) {
            return false;
        }

        $token = (string) $request->input('_create_token');
        $tokens = $request->session()->get(self::CREATE_TOKEN_SESSION_KEY, []);

        if (! isset($tokens[$token]) || $tokens[$token] !== $scope) {
            return true;
        }

        unset($tokens[$token]);
        $request->session()->put(self::CREATE_TOKEN_SESSION_KEY, $tokens);

        return false;
    }
}
