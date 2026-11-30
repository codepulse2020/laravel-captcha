<?php

namespace CodePulse2020\Captcha\Providers;

use CodePulse2020\Captcha\Contracts\CaptchaProviderInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

abstract class AbstractProvider implements CaptchaProviderInterface
{
    /** 由使用者 token 造成的錯誤，屬正常的驗證失敗，不需紀錄。 */
    private const TOKEN_ERRORS = [
        'missing-input-response',
        'invalid-input-response',
        'expired-input-response',
        'already-seen-response',
        'invalid-or-already-seen-response',
        'timeout-or-duplicate',
    ];

    protected string $secretKey;

    /** @var list<string> */
    protected array $hostnames;

    public function __construct(array $config)
    {
        throw_unless($config['secret_key'] ?? null, InvalidArgumentException::class, "{$this->name()} provider is missing [secret_key].");

        $this->secretKey = $config['secret_key'];
        $this->hostnames = $config['hostnames'] ?? [];
    }

    abstract protected function name(): string;

    abstract protected function endpoint(): string;

    /** 此服務的驗證結果是否包含 action。 */
    abstract protected function supportsAction(): bool;

    public function verify(string $token, ?string $ip = null, ?string $action = null): bool
    {
        // 無法檢查 action 時必須明確失敗，不可當作已檢查。
        throw_if(
            $action !== null && ! $this->supportsAction(),
            InvalidArgumentException::class,
            "{$this->name()} provider does not support [action] verification.",
        );

        if (empty($token)) {
            return false;
        }

        $data = $this->siteverify($token, $ip);

        return ($data['success'] ?? false) === true
            && ($this->hostnames === [] || in_array($data['hostname'] ?? null, $this->hostnames, true))
            && ($action === null || ($data['action'] ?? null) === $action)
            && $this->passes($data);
    }

    protected function passes(array $data): bool
    {
        return true;
    }

    private function siteverify(string $token, ?string $ip): array
    {
        try {
            $response = Http::asForm()->timeout(5)->post($this->endpoint(), array_filter([
                'secret' => $this->secretKey,
                'response' => $token,
                'remoteip' => $ip,
            ]));
        } catch (ConnectionException $e) {
            Log::warning("Captcha [{$this->name()}] connection failed.", ['exception' => $e]);

            return [];
        }

        $data = $response->json();

        if (! is_array($data)) {
            Log::warning("Captcha [{$this->name()}] returned an unexpected response.", ['status' => $response->status()]);

            return [];
        }

        $errors = array_values(array_diff((array) ($data['error-codes'] ?? []), self::TOKEN_ERRORS));

        if ($errors !== []) {
            Log::warning("Captcha [{$this->name()}] returned errors.", ['status' => $response->status(), 'errors' => $errors]);
        }

        return $response->successful() ? $data : [];
    }
}
