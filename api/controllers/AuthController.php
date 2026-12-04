<?php

declare(strict_types=1);

namespace api\controllers;

use common\models\User;
use common\rbac\RbacDefinitions;
use common\services\ApiResourceSerializer;
use common\services\ApiTokenService;
use Yii;
use yii\web\Response;
use yii\web\UnauthorizedHttpException;

final class AuthController extends ApiController
{
	public function beforeAction($action): bool
	{
		if (in_array($action->id, ['logout', 'me'], true)) {
			$token = ApiTokenService::fromAuthorizationHeader(
				$this->request->headers->get('Authorization'),
			);

			if ($token === null || !Yii::$app->user->loginByAccessToken($token)) {
				throw new UnauthorizedHttpException('Authentication is required.');
			}
		}

		return parent::beforeAction($action);
	}

	public function actionLogin(): Response
	{
		$body = $this->body();
		$email = strtolower(trim((string) ($body['email'] ?? '')));
		$password = (string) ($body['password'] ?? '');

		if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
			return $this->validationError([
				'email' => ['A valid email is required.'],
				'password' => ['A password is required.'],
			]);
		}

		$user = User::findByEmail($email);

		if (!$user instanceof User || !$user->validatePassword($password)) {
			return $this->error('unauthorized', 'Invalid email or password.', 401);
		}

		$token = ApiTokenService::issue($user);

		return $this->asJson([
			'token' => $token['token'],
			'expiresAt' => $token['expiresAt']->format(DATE_ATOM),
			'user' => ApiResourceSerializer::user($user, $this->role($user)),
		]);
	}

	public function actionRegister(): Response
	{
		$body = $this->body();
		$name = trim((string) ($body['name'] ?? ''));
		$email = strtolower(trim((string) ($body['email'] ?? '')));
		$password = (string) ($body['password'] ?? '');
		$fields = [];

		if ($name === '' || mb_strlen($name) > 100) {
			$fields['name'] = ['Name is required and must be at most 100 characters.'];
		}

		if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
			$fields['email'] = ['A valid email is required.'];
		}

		if (mb_strlen($password) < 8) {
			$fields['password'] = ['Password must contain at least 8 characters.'];
		}

		if ($fields !== []) {
			return $this->validationError($fields);
		}

		if (User::find()->where(['email' => $email])->exists()) {
			return $this->error('email_in_use', 'The email is already registered.', 409);
		}

		$user = new User([
			'username' => $name,
			'email' => $email,
			'password' => $password,
			'status' => User::STATUS_ACTIVE,
		]);

		if (!$user->save()) {
			return $this->validationError($this->modelErrors($user));
		}

		$customer = Yii::$app->authManager->getRole(RbacDefinitions::ROLE_CUSTOMER);

		if ($customer !== null) {
			Yii::$app->authManager->assign($customer, $user->getId());
		}

		Yii::$app->response->setStatusCode(201);

		return $this->asJson(ApiResourceSerializer::user($user, RbacDefinitions::ROLE_CUSTOMER));
	}

	public function actionLogout(): Response
	{
		$token = ApiTokenService::fromAuthorizationHeader(
			$this->request->headers->get('Authorization'),
		);

		if ($token !== null) {
			ApiTokenService::revoke($token);
		}

		return $this->asJson(null)->setStatusCode(204);
	}

	public function actionMe(): Response
	{
		$user = $this->currentUser();

		if ($this->request->isGet) {
			return $this->asJson(ApiResourceSerializer::user($user, $this->role($user)));
		}

		if ($this->request->isDelete) {
			ApiTokenService::revokeAll($user);
			// Keep historical orders and tickets intact while making the identity
			// unusable through User::findIdentity().
			$user->status = User::STATUS_DELETED;
			$user->save(false, ['status', 'updated_at']);

			return $this->asJson(null)->setStatusCode(204);
		}

		$body = $this->body();
		$name = trim((string) ($body['name'] ?? ''));
		$email = strtolower(trim((string) ($body['email'] ?? '')));
		$fields = [];

		if ($name === '' || mb_strlen($name) > 100) {
			$fields['name'] = ['Name is required and must be at most 100 characters.'];
		}

		if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
			$fields['email'] = ['A valid email is required.'];
		}

		if ($fields !== []) {
			return $this->validationError($fields);
		}

		if (User::find()->where(['email' => $email])->andWhere(['<>', 'id', $user->id])->exists()) {
			return $this->error('email_in_use', 'The email is already used by another account.', 409);
		}

		$user->username = $name;
		$user->email = $email;

		if (!$user->save()) {
			return $this->validationError($this->modelErrors($user));
		}

		return $this->asJson(ApiResourceSerializer::user($user, $this->role($user)));
	}

	private function currentUser(): User
	{
		$user = Yii::$app->user->identity;

		if (!$user instanceof User) {
			throw new \yii\web\UnauthorizedHttpException('Authentication is required.');
		}

		return $user;
	}

	private function role(User $user): string
	{
		foreach ([RbacDefinitions::ROLE_ADMIN, RbacDefinitions::ROLE_EMPLOYEE, RbacDefinitions::ROLE_CUSTOMER] as $role) {
			if (Yii::$app->authManager->checkAccess($user->getId(), $role)) {
				return $role;
			}
		}

		return RbacDefinitions::ROLE_CUSTOMER;
	}

	/** @return array<string, list<string>> */
	private function modelErrors(User $user): array
	{
		$errors = [];
		foreach ($user->getErrors() as $attribute => $messages) {
			$errors[$attribute] = array_values(array_map('strval', $messages));
		}

		return $errors;
	}
}
