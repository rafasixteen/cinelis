<?php

declare(strict_types=1);

namespace frontoffice\controllers;

use common\rbac\RbacDefinitions;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;

/** The home page is the movie catalogue. */
final class HomeController extends Controller
{
	public function behaviors(): array
	{
		return [
			'access' => [
				'class' => AccessControl::class,
				'rules' => [
					[
						'allow' => true,
						'roles' => [RbacDefinitions::PERMISSION_FRONT_OFFICE_VIEW],
					],
				],
			],
			'verbs' => [
				'class' => VerbFilter::class,
				'actions' => [
					'*' => ['GET', 'HEAD'],
				],
			],
		];
	}

	public function actionIndex(string $q = '', string $genre = ''): string
	{
		return (new MovieController('movie', Yii::$app))->actionIndex($q, $genre);
	}
}
