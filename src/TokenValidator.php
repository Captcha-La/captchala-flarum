<?php

/*
 * This file is part of captchala/flarum.
 *
 * Copyright (c) 2026 CaptchaLa.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Captchala\Flarum;

use Captchala\Cms\Errors;
use Flarum\Foundation\ValidationException;

/**
 * Checks a submitted pass token with the CaptchaLa API (through the
 * official PHP SDK). Each request validates
 * at most one pass token: a pass token is single-use, so a second check in
 * the same request would fail.
 */
class TokenValidator
{
    /** @var array{0:?string}|null */
    private ?array $done = null;

    public function __construct(protected ClientFactory $clients)
    {
    }

    /**
     * @return string|null error code, or null when the token is valid
     *                     (or the extension has no keys yet)
     */
    public function check($token, string $action): ?string
    {
        if ($this->done !== null) {
            return $this->done[0];
        }

        return ($this->done = [$this->run($token, $action)])[0];
    }

    /**
     * Throw a Flarum validation error for the captchalaToken field on failure.
     */
    public function assert($token, string $action): void
    {
        $code = $this->check($token, $action);
        if ($code !== null) {
            throw new ValidationException(['captchalaToken' => self::message($code)]);
        }
    }

    public static function message(string $code): string
    {
        if ($code === 'empty_token') {
            return 'Please complete the CAPTCHA verification.';
        }

        return Errors::standardize($code);
    }

    private function run($token, string $action): ?string
    {
        if (! $this->clients->isConfigured()) {
            // No keys yet: keep the forum usable (the widget is not shown either).
            return null;
        }
        $token = is_string($token) ? trim($token) : '';
        if ($token === '') {
            return 'empty_token';
        }

        $result = $this->clients->make()->validate($token, false, null);
        if (! $result->isValid()) {
            return $result->getError() ?? 'invalid_token';
        }

        // The public test keys answer every token with action "test".
        $got = $result->getAction();
        $isTestToken = $got === 'test' && str_starts_with($token, 'pt_test_');
        if ($got !== null && $got !== $action && ! $isTestToken) {
            return 'token_action_mismatch';
        }

        return null;
    }
}
