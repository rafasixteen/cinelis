<?php

declare(strict_types=1);

namespace api\controllers;

use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

abstract class ApiController extends Controller
{
	/** @return array<string, mixed> */
	protected function body(): array
	{
		$body = $this->request->getBodyParams();

		if (!is_array($body)) {
			throw new BadRequestHttpException('The request body must be a JSON object.');
		}

		return $body;
	}

	/** @param array<string, string[]> $fields */
	protected function validationError(array $fields): Response
	{
		return $this->asJson([
			'code' => 'validation_error',
			'message' => 'The supplied data is invalid.',
			'fields' => $fields,
		])->setStatusCode(422);
	}

	protected function error(string $code, string $message, int $status): Response
	{
		return $this->asJson(['code' => $code, 'message' => $message])->setStatusCode($status);
	}

	protected function uuid(string $value): string
	{
		if (preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/i', $value) !== 1) {
			throw new NotFoundHttpException('The requested resource was not found.');
		}

		return $value;
	}

	/** @return array{page: int, perPage: int, offset: int} */
	protected function pagination(): array
	{
		$page = max(1, (int) $this->request->get('page', 1));
		$perPage = min(100, max(1, (int) $this->request->get('perPage', 20)));

		return ['page' => $page, 'perPage' => $perPage, 'offset' => ($page - 1) * $perPage];
	}

	/** @param list<mixed> $items */
	protected function paginationPayload(array $items, int $page, int $perPage, int $total): array
	{
		return [
			'items' => $items,
			'pagination' => ['page' => $page, 'perPage' => $perPage, 'total' => $total],
		];
	}
}
