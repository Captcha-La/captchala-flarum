# CaptchaLa for Flarum

![License](https://img.shields.io/badge/license-MIT-blue.svg)

A [Flarum](https://flarum.org) extension that protects signup, login, forgot
password, and posting against bots and spam, powered by
[CaptchaLa](https://captcha.la).

- Mandatory `server_token` flow — every challenge starts from a server-issued token and every submission is validated server-side (signup, login, password reset, new discussions and replies).
- One-click toggles for signup / signin / forgot password / posts.
- Built-in connection test in the admin settings page.
- MIT licensed.

## Installation

```sh
composer require captchala/flarum
```

Then enable **CaptchaLa** in your Flarum admin extensions list and fill in your
**App Key** and **App Secret** from your [CaptchaLa
dashboard](https://dash.captcha.la). Click **Test connection** to verify.

## How it works

- Each widget starts from a single-use server token issued by the forum
  (`POST /api/captchala/server-token`).
- Sign up, new discussions and replies send the pass token with the model
  and are checked when the model is saved; log in (`POST /login`) and
  password reset requests (`POST /api/forgot`) are checked by a middleware
  before Flarum handles them. Each token is validated once with the
  CaptchaLa API through the official PHP SDK.
- `POST /api/token` (API clients logging in with a password) is not
  challenged, so apps that use the API keep working.

Tested on Flarum 2.0.2.

## Updating

```sh
composer update captchala/flarum
```

## Support

- Dashboard: <https://dash.captcha.la>
- Email: supply@captcha.la
- Source: <https://github.com/Captcha-La/captchala-flarum>
