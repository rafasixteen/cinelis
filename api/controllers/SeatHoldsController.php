<?php

declare(strict_types=1);

namespace api\controllers;

use common\exceptions\SeatUnavailableException;
use common\services\ApiResourceSerializer;
use common\services\SeatEventPublisher;
use common\services\SeatHoldService;
use Yii;
use yii\web\Response;

final class SeatHoldsController extends AuthenticatedController
{
	public function actionCreate(string $sessionId): Response
	{
		$sessionId = $this->uuid($sessionId);
		$body = $this->body();
		$seatIds = $body['seatIds'] ?? null;

		if (!is_array($seatIds) || $seatIds === []) {
			return $this->validationError(['seatIds' => ['At least one seat ID is required.']]);
		}

		$seatIds = array_values(array_map('strval', $seatIds));

		if (count($seatIds) !== count(array_unique($seatIds))) {
			return $this->validationError(['seatIds' => ['Seat IDs must be unique.']]);
		}

		foreach ($seatIds as $seatId) {
			if (preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/i', $seatId) !== 1) {
				return $this->validationError(['seatIds' => ['Every seat ID must be a UUID.']]);
			}
		}

		try {
			$result = SeatHoldService::create($sessionId, $seatIds, (string) Yii::$app->user->id);
		} catch (SeatUnavailableException $error) {
			return $this->error('seat_unavailable', $error->getMessage(), 409);
		}

		// This is deliberately the checkout/payment boundary. GET /seats is read-only
		// and never creates holds or publishes MQTT events.
		SeatEventPublisher::publish($sessionId, 'seat.held', $seatIds, $result['expiresAt']);
		Yii::$app->response->setStatusCode(201);

		return $this->asJson([
			'sessionId' => $sessionId,
			'seats' => array_map(
				static fn ($seat): array => ApiResourceSerializer::seat($seat),
				$result['seats'],
			),
			'expiresAt' => (new \DateTimeImmutable($result['expiresAt'], new \DateTimeZone('UTC')))->format(DATE_ATOM),
		]);
	}
}
