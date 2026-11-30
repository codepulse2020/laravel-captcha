<?php

// 檔案位置：tests/Unit/Rules/CaptchaRuleTest.php
// 執行指令：vendor/bin/pest --filter=CaptchaRuleTest

use CodePulse2020\Captcha\Facades\Captcha;
use CodePulse2020\Captcha\Providers\NullProvider;
use CodePulse2020\Captcha\Rules\CaptchaRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

beforeEach(function () {
    config()->set('captcha.default', 'recaptcha');
    config()->set('captcha.providers.recaptcha', [
        'site_key' => 'test-site-key',
        'secret_key' => 'test-secret-key',
        'version' => 'v2',
    ]);
});

it('passes validation when captcha verification succeeds', function () {
    // Arrange
    Http::fake([
        'www.google.com/recaptcha/api/siteverify' => Http::response(['success' => true]),
    ]);

    // Act
    $validator = Validator::make(
        ['captcha_token' => 'valid-token'],
        ['captcha_token' => ['required', new CaptchaRule]],
    );

    // Assert
    expect($validator->passes())->toBeTrue();
});

it('fails validation when captcha verification fails', function () {
    // Arrange
    Http::fake([
        'www.google.com/recaptcha/api/siteverify' => Http::response(['success' => false]),
    ]);

    // Act
    $validator = Validator::make(
        ['captcha_token' => 'invalid-token'],
        ['captcha_token' => ['required', new CaptchaRule]],
    );

    // Assert
    expect($validator->fails())->toBeTrue();
    expect($validator->errors()->has('captcha_token'))->toBeTrue();
});

it('uses specified driver for validation', function () {
    // Arrange
    config()->set('captcha.providers.turnstile', [
        'site_key' => 'turnstile-site-key',
        'secret_key' => 'turnstile-secret-key',
    ]);

    Http::fake([
        'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true]),
    ]);

    // Act
    $validator = Validator::make(
        ['captcha_token' => 'valid-token'],
        ['captcha_token' => ['required', new CaptchaRule('turnstile')]],
    );

    // Assert
    expect($validator->passes())->toBeTrue();

    Http::assertSent(function ($request) {
        return str_contains($request->url(), 'cloudflare.com');
    });
});

it('throws exception for unsupported driver', function () {
    new CaptchaRule('invalid-driver');
})->throws(InvalidArgumentException::class, 'Unsupported captcha driver [invalid-driver]');

it('fails instead of throwing on non-string values', function (mixed $value, array $rules) {
    Http::fake();

    $validator = Validator::make(['captcha_token' => $value], ['captcha_token' => [...$rules, new CaptchaRule]]);

    expect($validator->fails())->toBeTrue();
    Http::assertNothingSent();
})->with([
    'array' => [['x']],
    'null' => [null],
    'integer' => [1],
])->with([
    'no other rules' => [[]],
    'required' => [['required']],
    'nullable' => [['nullable']],
    'string' => [['string']],
]);

it('fails when the field is missing or empty', function (array $data) {
    Http::fake();

    expect(Validator::make($data, ['captcha_token' => [new CaptchaRule]])->fails())->toBeTrue();
    Http::assertNothingSent();
})->with([
    'missing' => [[]],
    'empty' => [['captcha_token' => '']],
]);

it('passes without a token or keys when disabled', function (?string $driver) {
    config()->set('captcha.enabled', false);
    config()->set('captcha.providers', []);
    Http::fake();

    expect(Validator::make([], ['captcha_token' => [new CaptchaRule($driver)]])->passes())->toBeTrue();
    Http::assertNothingSent();
})->with([null, 'recaptcha', 'turnstile', 'hcaptcha']);

it('checks the action', function () {
    config()->set('captcha.providers.turnstile', ['secret_key' => 'test']);
    Http::fake(['*' => Http::response(['success' => true, 'action' => 'login'])]);

    $passes = fn (string $action) => Validator::make(
        ['captcha_token' => 'token'],
        ['captcha_token' => [new CaptchaRule('turnstile', $action)]],
    )->passes();

    expect($passes('login'))->toBeTrue()
        ->and($passes('register'))->toBeFalse();
});

it('accepts custom drivers', function () {
    Captcha::extend('custom', fn () => new NullProvider);

    expect(Validator::make(['captcha_token' => 'x'], ['captcha_token' => [new CaptchaRule('custom')]])->passes())->toBeTrue();
});
