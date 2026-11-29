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

namespace Captchala\Flarum\Middleware;

use Captchala\Cms\Action;
use Captchala\Flarum\Settings\SettingsRepository;
use Captchala\Flarum\TokenValidator;
use Illuminate\Support\Arr;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Log in (forum POST /login) and password reset requests (api POST
 * /forgot) do not save a model, so their pass token is checked here,
 * before Flarum's own controller runs.
 */
class ValidateAuthForms implements MiddlewareInterface
{
    public function __construct(
        protected TokenValidator $validator,
        protected SettingsRepository $settings,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($request->getMethod() !== 'POST') {
            return $handler->handle($request);
        }

        $path = rtrim($request->getUri()->getPath(), '/');
        $action = null;
        if (str_ends_with($path, '/login') && $this->settings->protectsSignin()) {
            $action = Action::LOGIN;
        } elseif (str_ends_with($path, '/forgot') && $this->settings->protectsForgot()) {
            // The api stack sees its paths without the /api prefix.
            $action = Action::LOST_PASSWORD;
        }
        if ($action === null) {
            return $handler->handle($request);
        }

        $body = $request->getParsedBody();
        if (! is_array($body) || $body === []) {
            $raw = (string) $request->getBody();
            $request->getBody()->rewind();
            $body = json_decode($raw, true);
        }
        $token = is_array($body) ? Arr::get($body, 'captchalaToken') : null;
        $code = $this->validator->check($token, $action);
        if ($code === null) {
            return $handler->handle($request);
        }

        return new JsonResponse([
            'errors' => [[
                'status' => '422',
                'code' => 'validation_error',
                'detail' => TokenValidator::message($code),
                'source' => ['pointer' => '/data/attributes/captchalaToken'],
            ]],
        ], 422);
    }
}
