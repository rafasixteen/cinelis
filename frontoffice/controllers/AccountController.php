<?php

namespace frontoffice\controllers;

use common\models\LoginForm;
use common\models\Order;
use common\models\User;
use common\rbac\RbacDefinitions;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\Response;

final class AccountController extends Controller
{
	public function behaviors(): array
	{
		return [
			'access' => [
				'class' => AccessControl::class,
				'rules' => [
					[
						'actions' => ['login', 'register', 'recover'],
						'allow' => true,
						'roles' => ['?'],
					],
					[
						'actions' => ['index', 'history', 'logout'],
						'allow' => true,
						'roles' => ['@'],
					],
				],
			],
			'verbs' => [
				'class' => VerbFilter::class,
				'actions' => [
					'login' => ['GET', 'POST'],
					'register' => ['GET', 'POST'],
					'recover' => ['GET', 'POST'],
					'logout' => ['POST'],
				],
			],
		];
	}

	public function actionIndex(): string
	{
		return $this->render(
			'index',
			[
				'identity' => Yii::$app->user->identity,
				'orders' => $this->orders(),
			],
		);
	}

	public function actionLogin(): Response|string
	{
		$model = new LoginForm();

		if (Yii::$app->request->isPost
			&& $model->load(Yii::$app->request->post())
			&& $model->login()) {
			return $this->goBack(['/account/index']);
		}

		return $this->render(
			'login',
			[
				'register' => false,
				'loginModel' => $model,
				'registerModel' => new User(),
			],
		);
	}

	public function actionRegister(): Response|string
	{
		$model = new User();
		$model->status = User::STATUS_ACTIVE;

		if (Yii::$app->request->isPost && $model->load(Yii::$app->request->post())) {
			$authManager = Yii::$app->authManager;
			$customerRole = $authManager->getRole(RbacDefinitions::ROLE_CUSTOMER);

			if ($customerRole === null) {
				throw new \RuntimeException('Customer role is not initialized. Run yii rbac/init first.');
			}

			if ($model->save()) {
				$authManager->assign($customerRole, (string) $model->getId());
				Yii::$app->user->login($model, 30 * 24 * 60 * 60);

				return $this->goBack(['/account/index']);
			}
		}

		return $this->render(
			'login',
			[
				'register' => true,
				'loginModel' => new LoginForm(),
				'registerModel' => $model,
			],
		);
	}

	public function actionHistory(): string
	{
		return $this->render(
			'history',
			['orders' => $this->orders()],
		);
	}

	public function actionRecover(): string
	{
		return $this->render('recover');
	}

	public function actionLogout(): Response
	{
		Yii::$app->user->logout();

		return $this->redirect(['/home/index']);
	}

	/** @return list<Order> The signed-in user's orders, newest first. */
	private function orders(): array
	{
		return Order::find()
			->where(['user_id' => Yii::$app->user->id])
			->with(['tickets.session.movie'])
			->orderBy(['created_at' => SORT_DESC])
			->all();
	}
}
