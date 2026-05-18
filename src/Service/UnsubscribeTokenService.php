<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Core\Configure;
use Cake\Utility\Security;

/**
 * Signs and verifies the HMAC tokens that ride along on the
 * unsubscribe links in every outbound email. One-click — no login
 * challenge — because Australian spam law demands the unsubscribe
 * journey can't have meaningful friction.
 *
 * Token shape: base64url("<user_id>.<channel>.<expiry>.<hmac>")
 * where hmac = sha256(Security.salt + user_id + channel + expiry).
 *
 * - user_id : numeric users.id
 * - channel : 'weekly_digest' | 'new_session_alerts' | 'broadcast'
 * - expiry  : unix ts; tokens expire 30 days after generation
 * - hmac    : prevents tampering with any of the above
 *
 * channel === 'all' is a special value that unsubscribes from every
 * channel at once (used by the "unsubscribe from everything" link in
 * the manual broadcast emails Sharon sends).
 */
class UnsubscribeTokenService
{
    public const CHANNELS = ['weekly_digest', 'new_session_alerts', 'broadcast', 'all'];

    /** Default 30-day window. Plenty for someone to act on an email. */
    public const TTL_SECONDS = 30 * 24 * 60 * 60;

    public static function generate(int $userId, string $channel, ?int $expiry = null): string
    {
        if (!in_array($channel, self::CHANNELS, true)) {
            throw new \InvalidArgumentException("Unknown channel: $channel");
        }
        $expiry ??= time() + self::TTL_SECONDS;
        $payload = "$userId.$channel.$expiry";
        $hmac    = hash_hmac('sha256', $payload, self::secret());
        // base64url so the token survives sitting in an email body without
        // being chewed up by quoted-printable encoding.
        return self::base64UrlEncode($payload . '.' . $hmac);
    }

    /**
     * @return array{user_id:int, channel:string, expiry:int}|null
     */
    public static function verify(string $token): ?array
    {
        $decoded = self::base64UrlDecode($token);
        if ($decoded === null) return null;

        $parts = explode('.', $decoded);
        if (count($parts) !== 4) return null;

        [$userId, $channel, $expiry, $hmac] = $parts;
        if (!ctype_digit($userId) || !ctype_digit($expiry)) return null;
        if (!in_array($channel, self::CHANNELS, true)) return null;
        if ((int)$expiry < time()) return null;

        $payload = "$userId.$channel.$expiry";
        $expectedHmac = hash_hmac('sha256', $payload, self::secret());
        if (!hash_equals($expectedHmac, $hmac)) return null;

        return [
            'user_id' => (int)$userId,
            'channel' => $channel,
            'expiry'  => (int)$expiry,
        ];
    }

    private static function secret(): string
    {
        // Cake's bootstrap consumes Security.salt out of Configure into
        // Security::setSalt(), so we go through Security::getSalt() here.
        // Configure::read('Security.salt') returns null after bootstrap.
        // The trailing constant scopes tokens to this service so a
        // hypothetical collision with Cake's CSRF tokens (different
        // hashing context) can't cross-validate.
        return Security::getSalt() . '|hs-unsubscribe-v1';
    }

    private static function base64UrlEncode(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $token): ?string
    {
        $pad = strlen($token) % 4;
        if ($pad) $token .= str_repeat('=', 4 - $pad);
        $raw = base64_decode(strtr($token, '-_', '+/'), true);
        return $raw === false ? null : $raw;
    }
}
