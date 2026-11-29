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

namespace Captchala\Flarum\Listener;

use Captchala\Flarum\Settings\SettingsRepository;
use Captchala\Flarum\TokenValidator;

/**
 * Shared base for the model-saving listeners. Each subclass declares
 * handle($event) and calls $this->assertToken(...).
 */
abstract class AbstractValidate
{
    public function __construct(
        protected TokenValidator $validator,
        protected SettingsRepository $settings,
    ) {
    }

    protected function assertToken($token, string $action): void
    {
        $this->validator->assert($token, $action);
    }
}
