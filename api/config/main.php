<?php

use yii\helpers\ArrayHelper;

return ArrayHelper::merge(
	require dirname(__DIR__, 2).'/common/config/main.php',
	[
		'id' => 'app-api',
		'basePath' => dirname(__DIR__),
		'vendorPath' => dirname(__DIR__, 2).'/vendor',
		'controllerNamespace' => 'api\controllers',
		'components' => [
			// Use Yii's User component for identity lookup, but keep the API stateless.
			// Bearer tokens are stored and validated through User::findIdentityByAccessToken().
			'user' => [
				'identityClass' => common\models\User::class,
				'enableSession' => false,
				'enableAutoLogin' => false,
			],
			// Requests arrive behind Caddy's /api prefix and use JSON bodies.
			// CSRF is disabled because authentication uses Bearer tokens, not cookies.
			'request' => [
				'baseUrl' => $_SERVER['HTTP_X_FORWARDED_PREFIX'] ?? '',
				'enableCsrfValidation' => false,
				'enableCsrfCookie' => false,
				'parsers' => [
					'application/json' => yii\web\JsonParser::class,
				],
			],
			'urlManager' => [
				'enablePrettyUrl' => true,
				'showScriptName' => false,
				'rules' => [
					'GET health' => 'health/index',
					'POST v1/auth/login' => 'auth/login',
					'POST v1/auth/logout' => 'auth/logout',
					'POST v1/auth/register' => 'auth/register',
					'GET v1/auth/me' => 'auth/me',
					'PUT v1/auth/me' => 'auth/me',
					'DELETE v1/auth/me' => 'auth/me',
					'GET v1/movies' => 'movies/index',
					'GET v1/movies/<movieId:[0-9a-fA-F-]+>' => 'movies/view',
					'GET v1/movies/<movieId:[0-9a-fA-F-]+>/sessions' => 'movies/sessions',
					'GET v1/sessions/<sessionId:[0-9a-fA-F-]+>' => 'sessions/view',
					'GET v1/sessions/<sessionId:[0-9a-fA-F-]+>/seats' => 'sessions/seats',
					'POST v1/sessions/<sessionId:[0-9a-fA-F-]+>/holds' => 'seat-holds/create',
					'POST v1/orders' => 'orders/create',
					'GET v1/orders' => 'orders/index',
					'GET v1/orders/<orderId:[0-9a-fA-F-]+>' => 'orders/view',
					'GET v1/tickets' => 'tickets/index',
					'GET v1/tickets/<ticketId:[0-9a-fA-F-]+>' => 'tickets/view',
				],
			],
			// Return every API response as JSON, including framework errors.
			'response' => [
				'format' => yii\web\Response::FORMAT_JSON,
			],
			'log' => [
				'traceLevel' => YII_DEBUG ? 3 : 0,
				'targets' => [
					[
						'class' => yii\log\FileTarget::class,
						'levels' => ['error', 'warning'],
						'logFile' => '@api/runtime/logs/api.log',
					],
				],
			],
		],
	],
);
