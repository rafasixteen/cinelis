<?php

declare(strict_types=1);

namespace common\models;

use yii\db\ActiveRecord;

/**
 * Opaque API Bearer token persisted as a hash.
 *
 * @property string $id
 * @property string $user_id
 * @property string $token_hash
 * @property string $expires_at
 * @property string|null $revoked_at
 * @property string $created_at
 * @property User $user
 */
final class ApiToken extends ActiveRecord
{
	public static function tableName(): string
	{
		return 'api_tokens';
	}

	public function getUser()
	{
		return $this->hasOne(User::class, ['id' => 'user_id']);
	}
}
