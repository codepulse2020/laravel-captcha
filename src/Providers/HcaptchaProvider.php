<?php

namespace CodePulse2020\Captcha\Providers;

class HcaptchaProvider extends AbstractProvider
{
    protected function name(): string
    {
        return 'Hcaptcha';
    }

    protected function endpoint(): string
    {
        return 'https://api.hcaptcha.com/siteverify';
    }

    protected function supportsAction(): bool
    {
        return false;
    }
}
