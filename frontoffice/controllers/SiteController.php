<?php

namespace frontoffice\controllers;

use common\rbac\RbacDefinitions;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;

final class SiteController extends Controller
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

	public function actions(): array
	{
		return [
			'error' => [
				'class' => 'yii\\web\\ErrorAction',
			],
		];
	}

	public function actionContact(): string
	{
		return $this->render(
			'information',
			[
				'page' => 'contact',
			],
		);
	}

	public function actionHelp(): string
	{
		return $this->render(
			'information',
			[
				'page' => 'help',
			],
		);
	}

	public function actionPrivacy(): string
	{
		return $this->render(
			'information',
			[
				'page' => 'privacy',
			],
		);
	}
}
