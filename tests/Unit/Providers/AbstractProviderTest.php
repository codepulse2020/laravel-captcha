<?php

// 檔案位置：tests/Unit/Providers/AbstractProviderTest.php
// 執行指令：vendor/bin/pest --filter=AbstractProviderTest

use CodePulse2020\Captcha\Providers\HcaptchaProvider;
use CodePulse2020\Captcha\Providers\RecaptchaProvider;
use CodePulse2020\Captcha\Providers\TurnstileProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

dataset('providers', [RecaptchaProvider::class, TurnstileProvider::class, HcaptchaProvider::class]);

it('checks the hostname when configured', function (string $provider) {
    Http::fake(['*' => Http::response(['success' => true, 'hostname' => 'example.com'])]);

    expect((new $provider(['secret_key' => 's', 'hostnames' => ['example.com']]))->verify('token'))->toBeTrue()
        ->and((new $provider(['secret_key' => 's', 'hostnames' => ['other.com']]))->verify('token'))->toBeFalse();
})->with('providers');

it('rejects a response without hostname when hostnames are configured', function (string $provider) {
    Http::fake(['*' => Http::response(['success' => true])]);

    expect((new $provider(['secret_key' => 's', 'hostnames' => ['example.com']]))->verify('token'))->toBeFalse();
})->with('providers');

it('logs configuration errors without leaking the token or secret', function (string $provider) {
    Http::fake(['*' => Http::response(['success' => false, 'error-codes' => ['invalid-input-secret']])]);
    Log::spy();

    expect((new $provider(['secret_key' => 'top-secret']))->verify('user-token'))->toBeFalse();

    Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context) {
        $logged = $message.json_encode($context);

        return $context['errors'] === ['invalid-input-secret']
            && ! str_contains($logged, 'top-secret')
            && ! str_contains($logged, 'user-token');
    });
})->with('providers');

it('does not log ordinary token failures', function (string $provider) {
    Http::fake(['*' => Http::response(['success' => false, 'error-codes' => ['timeout-or-duplicate']])]);
    Log::spy();

    expect((new $provider(['secret_key' => 's']))->verify('token'))->toBeFalse();

    Log::shouldNotHaveReceived('warning');
})->with('providers');

it('logs connection errors', function (string $provider) {
    Http::fake(['*' => fn () => throw new ConnectionException]);
    Log::spy();

    expect((new $provider(['secret_key' => 's']))->verify('token'))->toBeFalse();

    Log::shouldHaveReceived('warning')->once();
})->with('providers');

it('rejects and logs a non-JSON response', function (string $provider) {
    Http::fake(['*' => Http::response('Bad Gateway', 502)]);
    Log::spy();

    expect((new $provider(['secret_key' => 's']))->verify('token'))->toBeFalse();

    Log::shouldHaveReceived('warning')->once();
})->with('providers');

it('rejects an error status even if the body claims success', function (string $provider) {
    Http::fake(['*' => Http::response(['success' => true], 500)]);

    expect((new $provider(['secret_key' => 's']))->verify('token'))->toBeFalse();
})->with('providers');
