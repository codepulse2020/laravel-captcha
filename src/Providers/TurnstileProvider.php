<?php

namespace CodePulse2020\Captcha\Providers;

class TurnstileProvider extends AbstractProvider
{
    protected function name(): string
    {
        return 'Turnstile';
    }

    protected function endpoint(): string
    {
        return 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
    }

    protected function supportsAction(): bool
    {
        return true;
    }
}
