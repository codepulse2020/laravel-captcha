<?php

namespace CodePulse2020\Captcha\Providers;

use CodePulse2020\Captcha\Contracts\CaptchaProviderInterface;

/** 停用驗證時使用，一律通過。 */
class NullProvider implements CaptchaProviderInterface
{
    public function verify(string $token, ?string $ip = null, ?string $action = null): bool
    {
        return true;
    }
}
