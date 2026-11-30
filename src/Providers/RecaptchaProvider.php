<?php

namespace CodePulse2020\Captcha\Providers;

use InvalidArgumentException;

class RecaptchaProvider extends AbstractProvider
{
    protected string $version;

    protected float $score;

    public function __construct(array $config)
    {
        parent::__construct($config);

        $version = strtolower((string) ($config['version'] ?? 'v2'));
        $score = $config['score'] ?? 0.5;

        throw_unless(
            in_array($version, ['v2', 'v3'], true),
            InvalidArgumentException::class,
            "Recaptcha provider has an invalid [version] [{$version}]. Supported: v2, v3.",
        );

        throw_unless(
            is_numeric($score) && $score >= 0 && $score <= 1,
            InvalidArgumentException::class,
            'Recaptcha provider [score] must be a number between 0 and 1.',
        );

        $this->version = $version;
        $this->score = (float) $score;
    }

    protected function name(): string
    {
        return 'Recaptcha';
    }

    protected function endpoint(): string
    {
        return 'https://www.google.com/recaptcha/api/siteverify';
    }

    protected function supportsAction(): bool
    {
        return $this->version === 'v3';
    }

    protected function passes(array $data): bool
    {
        // v2 的回應沒有 score。
        return $this->version === 'v2'
            || (isset($data['score']) && $data['score'] >= $this->score);
    }
}
