<?php

// 檔案位置：tests/Unit/Providers/RecaptchaProviderTest.php
// 執行指令：vendor/bin/pest --filter=RecaptchaProviderTest

use CodePulse2020\Captcha\Providers\RecaptchaProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

function makeRecaptchaProvider(array $overrides = []): RecaptchaProvider
{
    return new RecaptchaProvider(array_merge([
        'site_key' => 'test-site-key',
        'secret_key' => 'test-secret-key',
        'version' => 'v2',
        'score' => 0.5,
    ], $overrides));
}

it('verifies v2 token successfully', function () {
    // Arrange
    Http::fake([
        'www.google.com/recaptcha/api/siteverify' => Http::response(['success' => true]),
    ]);

    // Act
    $result = makeRecaptchaProvider()->verify('valid-token', '127.0.0.1');

    // Assert
    expect($result)->toBeTrue();

    Http::assertSent(function ($request) {
        return $request->url() === 'https://www.google.com/recaptcha/api/siteverify'
            && $request['secret'] === 'test-secret-key'
            && $request['response'] === 'valid-token'
            && $request['remoteip'] === '127.0.0.1';
    });
});

it('returns false when v2 verification fails', function () {
    // Arrange
    Http::fake([
        'www.google.com/recaptcha/api/siteverify' => Http::response(['success' => false]),
    ]);

    // Act
    $result = makeRecaptchaProvider()->verify('invalid-token');

    // Assert
    expect($result)->toBeFalse();
});

it('verifies v3 token with passing score', function () {
    // Arrange
    Http::fake([
        'www.google.com/recaptcha/api/siteverify' => Http::response([
            'success' => true,
            'score' => 0.9,
        ]),
    ]);

    // Act
    $result = makeRecaptchaProvider(['version' => 'v3', 'score' => 0.5])->verify('valid-token');

    // Assert
    expect($result)->toBeTrue();
});

it('returns false when v3 score is below threshold', function () {
    // Arrange
    Http::fake([
        'www.google.com/recaptcha/api/siteverify' => Http::response([
            'success' => true,
            'score' => 0.2,
        ]),
    ]);

    // Act
    $result = makeRecaptchaProvider(['version' => 'v3', 'score' => 0.5])->verify('bot-token');

    // Assert
    expect($result)->toBeFalse();
});

it('returns false for empty token', function () {
    // Arrange
    Http::fake();

    // Act
    $result = makeRecaptchaProvider()->verify('');

    // Assert
    expect($result)->toBeFalse();
    Http::assertNothingSent();
});

it('returns false when connection fails', function () {
    // Arrange
    Http::fake([
        'www.google.com/recaptcha/api/siteverify' => fn () => throw new ConnectionException,
    ]);

    // Act
    $result = makeRecaptchaProvider()->verify('valid-token');

    // Assert
    expect($result)->toBeFalse();
});

it('does not require site_key', function () {
    expect(new RecaptchaProvider(['secret_key' => 'test']))->toBeInstanceOf(RecaptchaProvider::class);
});

it('throws exception when secret_key is missing', function () {
    new RecaptchaProvider(['site_key' => 'test']);
})->throws(InvalidArgumentException::class, 'Recaptcha provider is missing [secret_key].');

it('checks the score regardless of version letter case', function () {
    Http::fake(['*' => Http::response(['success' => true, 'score' => 0.0])]);

    expect(makeRecaptchaProvider(['version' => 'V3'])->verify('bot-token'))->toBeFalse();
});

it('returns false when a v3 response has no score', function () {
    Http::fake(['*' => Http::response(['success' => true])]);

    expect(makeRecaptchaProvider(['version' => 'v3', 'score' => 0])->verify('token'))->toBeFalse();
});

it('rejects an invalid version', function (string $version) {
    makeRecaptchaProvider(['version' => $version]);
})->with(['3', '', 'v4'])->throws(InvalidArgumentException::class, 'invalid [version]');

it('rejects an invalid score', function (mixed $score) {
    makeRecaptchaProvider(['score' => $score]);
})->with(['', 'abc', -0.1, 1.1])->throws(InvalidArgumentException::class, '[score] must be a number');

it('accepts a numeric string score from env', function () {
    Http::fake(['*' => Http::response(['success' => true, 'score' => 0.6])]);

    expect(makeRecaptchaProvider(['version' => 'v3', 'score' => '0.7'])->verify('token'))->toBeFalse()
        ->and(makeRecaptchaProvider(['version' => 'v3', 'score' => '0.5'])->verify('token'))->toBeTrue();
});

it('checks the v3 action', function () {
    Http::fake(['*' => Http::response(['success' => true, 'score' => 0.9, 'action' => 'login'])]);

    expect(makeRecaptchaProvider(['version' => 'v3'])->verify('token', null, 'login'))->toBeTrue()
        ->and(makeRecaptchaProvider(['version' => 'v3'])->verify('token', null, 'register'))->toBeFalse();
});

it('does not support action on v2', function () {
    makeRecaptchaProvider()->verify('token', null, 'login');
})->throws(InvalidArgumentException::class, 'does not support [action]');
