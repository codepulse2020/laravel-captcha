<?php

namespace CodePulse2020\Captcha\Facades;

use CodePulse2020\Captcha\CaptchaManager;
use CodePulse2020\Captcha\Contracts\CaptchaProviderInterface;
use Illuminate\Support\Facades\Facade;

/**
 * @method static CaptchaProviderInterface driver(?string $driver = null)
 * @method static bool verify(string $token, ?string $ip = null, ?string $action = null)
 * @method static bool isEnabled()
 * @method static string getDefaultDriver()
 * @method static array getSupportedDrivers()
 * @method static CaptchaManager extend(string $driver, \Closure $callback)
 *
 * @see CaptchaManager
 */
class Captcha extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return CaptchaManager::class;
    }
}
