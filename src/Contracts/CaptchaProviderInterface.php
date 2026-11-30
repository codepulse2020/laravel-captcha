<?php

namespace CodePulse2020\Captcha\Contracts;

interface CaptchaProviderInterface
{
    public function verify(string $token, ?string $ip = null, ?string $action = null): bool;
}
