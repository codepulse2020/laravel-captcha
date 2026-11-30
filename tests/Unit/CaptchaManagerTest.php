<?php

// 檔案位置：tests/Unit/CaptchaManagerTest.php
// 執行指令：vendor/bin/pest --filter=CaptchaManagerTest

use CodePulse2020\Captcha\CaptchaManager;
use CodePulse2020\Captcha\Contracts\CaptchaProviderInterface;
use CodePulse2020\Captcha\Providers\HcaptchaProvider;
use CodePulse2020\Captcha\Providers\NullProvider;
use CodePulse2020\Captcha\Providers\RecaptchaProvider;
use CodePulse2020\Captcha\Providers\TurnstileProvider;
use Illuminate\Support\Facades\Http;

it('returns default driver from config', function () {
    // Arrange
    config()->set('captcha.default', 'turnstile');
    config()->set('captcha.providers.turnstile', [
        'site_key' => 'test-site-key',
        'secret_key' => 'test-secret-key',
    ]);

    // Act
    $manager = app(CaptchaManager::class);

    // Assert
    expect($manager->getDefaultDriver())->toBe('turnstile');
});

it('creates recaptcha driver', function () {
    // Arrange
    config()->set('captcha.providers.recaptcha', [
        'site_key' => 'test-site-key',
        'secret_key' => 'test-secret-key',
        'version' => 'v2',
    ]);

    // Act
    $driver = app(CaptchaManager::class)->driver('recaptcha');

    // Assert
    expect($driver)->toBeInstanceOf(RecaptchaProvider::class);
});

it('creates turnstile driver', function () {
    // Arrange
    config()->set('captcha.providers.turnstile', [
        'site_key' => 'test-site-key',
        'secret_key' => 'test-secret-key',
    ]);

    // Act
    $driver = app(CaptchaManager::class)->driver('turnstile');

    // Assert
    expect($driver)->toBeInstanceOf(TurnstileProvider::class);
});

it('creates hcaptcha driver', function () {
    // Arrange
    config()->set('captcha.providers.hcaptcha', [
        'site_key' => 'test-site-key',
        'secret_key' => 'test-secret-key',
    ]);

    // Act
    $driver = app(CaptchaManager::class)->driver('hcaptcha');

    // Assert
    expect($driver)->toBeInstanceOf(HcaptchaProvider::class);
});

it('throws exception for unsupported driver', function () {
    // Act & Assert
    app(CaptchaManager::class)->driver('unsupported');
})->throws(InvalidArgumentException::class);

it('throws exception when provider config is missing', function () {
    // Arrange
    config()->set('captcha.providers.recaptcha', null);

    // Act & Assert
    app(CaptchaManager::class)->driver('recaptcha');
})->throws(InvalidArgumentException::class, 'Captcha provider [recaptcha] is not configured.');

it('returns supported drivers list', function () {
    // Act
    $drivers = app(CaptchaManager::class)->getSupportedDrivers();

    // Assert
    expect($drivers)->toBe(['recaptcha', 'turnstile', 'hcaptcha']);
});

it('skips verification when disabled', function () {
    // Arrange
    config()->set('captcha.enabled', false);

    Http::fake();

    // Act
    $result = app(CaptchaManager::class)->verify('any-token');

    // Assert
    expect($result)->toBeTrue();
    Http::assertNothingSent();
});

it('delegates verify to default driver', function () {
    // Arrange
    config()->set('captcha.default', 'recaptcha');
    config()->set('captcha.providers.recaptcha', [
        'site_key' => 'test-site-key',
        'secret_key' => 'test-secret-key',
    ]);

    Http::fake([
        'www.google.com/recaptcha/api/siteverify' => Http::response(['success' => true]),
    ]);

    // Act
    $result = app(CaptchaManager::class)->verify('valid-token', '127.0.0.1');

    // Assert
    expect($result)->toBeTrue();
});

it('skips verification for a specified driver when disabled', function () {
    config()->set('captcha.enabled', false);
    Http::fake();

    expect(app(CaptchaManager::class)->driver('turnstile')->verify('any-token'))->toBeTrue();
    Http::assertNothingSent();
});

it('still rejects an unsupported driver when disabled', function () {
    config()->set('captcha.enabled', false);

    app(CaptchaManager::class)->driver('unsupported');
})->throws(InvalidArgumentException::class);

it('resolves the enabled flag', function (mixed $value, bool $expected) {
    config()->set('captcha.enabled', $value);

    expect(app(CaptchaManager::class)->isEnabled())->toBe($expected);
})->with([
    [true, true], ['1', true], ['on', true],
    [null, true], ['', true], ['unknown', true],
    [false, false], ['0', false], ['off', false], ['false', false], [0, false],
]);

it('passes configured hostnames to the provider', function () {
    config()->set('captcha.hostnames', ['example.com']);
    config()->set('captcha.providers.turnstile', ['secret_key' => 'test']);
    Http::fake(['*' => Http::response(['success' => true, 'hostname' => 'evil.test'])]);

    expect(app(CaptchaManager::class)->driver('turnstile')->verify('token'))->toBeFalse();
});

it('keeps custom drivers registered with afterResolving across scope resets', function () {
    app()->afterResolving(
        CaptchaManager::class,
        fn (CaptchaManager $captcha) => $captcha->extend('custom', fn () => new NullProvider),
    );

    expect(app(CaptchaManager::class)->driver('custom'))->toBeInstanceOf(CaptchaProviderInterface::class);

    app()->forgetScopedInstances();

    expect(app(CaptchaManager::class)->getSupportedDrivers())->toContain('custom')
        ->and(app(CaptchaManager::class)->driver('custom'))->toBeInstanceOf(NullProvider::class);
});
