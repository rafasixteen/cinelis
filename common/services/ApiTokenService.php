<?php

declare(strict_types=1);

namespace common\services;

use common\models\ApiToken;
use common\models\User;
use DateTimeImmutable;
use DateTimeZone;
use Yii;
use yii\db\Expression;

final class ApiTokenService
{
	public const LIFETIME_SECONDS = 2_592_000;

	/**
	 * @return array{token: string, expiresAt: DateTimeImmutable}
	 */
	public static function issue(User $user): array
	{
		$plainToken = Yii::$app->security->generateRandomString(64);
		$expiresAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
		$expiresAt = $expiresAt->modify('+'.self::LIFETIME_SECONDS.' seconds');

		$model = new ApiToken([
			'user_id' => $user->getId(),
			'token_hash' => hash('sha256', $plainToken),
			'expires_at' => $expiresAt->format('Y-m-d H:i:s'),
			'created_at' => gmdate('Y-m-d H:i:s'),
		]);

		if (!$model->save(false)) {
			throw new \RuntimeException('Unable to create the API session.');
		}

		return [
			'token' => $plainToken,
			'expiresAt' => $expiresAt,
		];
	}

	public static function revoke(string $plainToken): void
	{
		ApiToken::updateAll(
			['revoked_at' => new Expression('CURRENT_TIMESTAMP')],
			['token_hash' => hash('sha256', $plainToken), 'revoked_at' => null],
		);
	}

	public static function revokeAll(User $user): void
	{
		ApiToken::updateAll(
			['revoked_at' => new Expression('CURRENT_TIMESTAMP')],
			['user_id' => $user->getId(), 'revoked_at' => null],
		);
	}

	public static function fromAuthorizationHeader(?string $header): ?string
	{
		if ($header === null || preg_match('/\ABearer\s+(.+)\z/i', trim($header), $matches) !== 1) {
			return null;
		}

		return trim($matches[1]) ?: null;
	}
}
