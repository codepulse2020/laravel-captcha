<?php

namespace CodePulse2020\Captcha;

use CodePulse2020\Captcha\Contracts\CaptchaProviderInterface;
use CodePulse2020\Captcha\Providers\HcaptchaProvider;
use CodePulse2020\Captcha\Providers\NullProvider;
use CodePulse2020\Captcha\Providers\RecaptchaProvider;
use CodePulse2020\Captcha\Providers\TurnstileProvider;
use Illuminate\Support\Manager;
use InvalidArgumentException;

class CaptchaManager extends Manager implements CaptchaProviderInterface
{
    protected array $supportedDrivers = ['recaptcha', 'turnstile', 'hcaptcha'];

    public function getSupportedDrivers(): array
    {
        return array_values(array_unique([...$this->supportedDrivers, ...array_keys($this->customCreators)]));
    }

    public function getDefaultDriver(): string
    {
        return $this->config->get('captcha.default', 'recaptcha');
    }

    public function createRecaptchaDriver(): RecaptchaProvider
    {
        return new RecaptchaProvider($this->getProviderConfig('recaptcha'));
    }

    public function createTurnstileDriver(): TurnstileProvider
    {
        return new TurnstileProvider($this->getProviderConfig('turnstile'));
    }

    public function createHcaptchaDriver(): HcaptchaProvider
    {
        return new HcaptchaProvider($this->getProviderConfig('hcaptcha'));
    }

    /**
     * 未設定、留空或無法辨識的值一律視為啟用，避免設定失誤導致驗證被關閉。
     */
    public function isEnabled(): bool
    {
        $enabled = $this->config->get('captcha.enabled');

        if ($enabled === null || $enabled === '') {
            return true;
        }

        return filter_var($enabled, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true;
    }

    /**
     * @param  string|null  $driver
     * @return CaptchaProviderInterface
     */
    public function driver($driver = null)
    {
        if ($this->isEnabled()) {
            return parent::driver($driver);
        }

        $driver ??= $this->getDefaultDriver();

        throw_unless(
            in_array($driver, $this->getSupportedDrivers(), true),
            InvalidArgumentException::class,
            "Driver [{$driver}] not supported.",
        );

        return new NullProvider;
    }

    public function verify(string $token, ?string $ip = null, ?string $action = null): bool
    {
        return $this->driver()->verify($token, $ip, $action);
    }

    protected function getProviderConfig(string $name): array
    {
        $config = $this->config->get("captcha.providers.{$name}");

        throw_unless($config, InvalidArgumentException::class, "Captcha provider [{$name}] is not configured.");

        return $config + ['hostnames' => $this->config->get('captcha.hostnames') ?? []];
    }
}
