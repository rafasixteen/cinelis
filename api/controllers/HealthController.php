<?php

namespace api\controllers;

class HealthController extends ApiController
{
	public function actionIndex(): array
	{
		return [
			'status' => 'ok',
		];
	}
}
