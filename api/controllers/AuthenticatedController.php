<?php

declare(strict_types=1);

namespace api\controllers;

use yii\filters\auth\HttpBearerAuth;

abstract class AuthenticatedController extends ApiController
{
	public function behaviors(): array
	{
		return [
			'authenticator' => [
				'class' => HttpBearerAuth::class,
			],
		];
	}
}
