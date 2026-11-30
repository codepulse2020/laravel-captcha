<?php

namespace CodePulse2020\Captcha\Rules;

use Closure;
use CodePulse2020\Captcha\CaptchaManager;
use Illuminate\Contracts\Validation\ValidationRule;
use InvalidArgumentException;

class CaptchaRule implements ValidationRule
{
    /** 欄位缺少或為空時仍須執行，避免不送 token 即可繞過驗證。 */
    public bool $implicit = true;

    public function __construct(protected ?string $driver = null, protected ?string $action = null)
    {
        if ($this->driver !== null) {
            $captcha = app(CaptchaManager::class);

            throw_unless(
                in_array($this->driver, $captcha->getSupportedDrivers(), true),
                InvalidArgumentException::class,
                "Unsupported captcha driver [{$this->driver}]. Supported: ".implode(', ', $captcha->getSupportedDrivers()).'.',
            );
        }
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $captcha = app(CaptchaManager::class);

        if (! $captcha->isEnabled()) {
            return;
        }

        if (! is_string($value) || ! $captcha->driver($this->driver)->verify($value, request()->ip(), $this->action)) {
            $fail('captcha::validation.captcha_failed')->translate();
        }
    }
}
