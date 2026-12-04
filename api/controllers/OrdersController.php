<?php

declare(strict_types=1);

namespace api\controllers;

use common\exceptions\SeatUnavailableException;
use common\models\Order;
use common\services\ApiResourceSerializer;
use common\services\OrderService;
use common\services\SeatEventPublisher;
use Yii;
use yii\web\Response;

final class OrdersController extends AuthenticatedController
{
	public function actionCreate(): Response
	{
		$body = $this->body();
		$sessionId = (string) ($body['sessionId'] ?? '');
		$seatIds = $body['seatIds'] ?? null;
		$fields = [];

		if (preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/i', $sessionId) !== 1) {
			$fields['sessionId'] = ['Session ID must be a UUID.'];
		}

		if (!is_array($seatIds) || $seatIds === []) {
			$fields['seatIds'] = ['At least one seat ID is required.'];
		} else {
			$seatIds = array_values(array_map('strval', $seatIds));

			if (count($seatIds) !== count(array_unique($seatIds))) {
				$fields['seatIds'] = ['Seat IDs must be unique.'];
			}
		}

		if ($fields !== []) {
			return $this->validationError($fields);
		}

		try {
			$order = OrderService::create($sessionId, $seatIds, (string) Yii::$app->user->id);
		} catch (SeatUnavailableException $error) {
			return $this->error('seat_unavailable', $error->getMessage(), 409);
		}

		SeatEventPublisher::publish(
			$sessionId,
			'seat.sold',
			array_map(static fn ($ticket): string => (string) $ticket->seat_id, $order->tickets),
		);
		Yii::$app->response->setStatusCode(201);

		return $this->asJson(ApiResourceSerializer::order($order));
	}

	public function actionIndex(): array
	{
		$pagination = $this->pagination();
		$query = Order::find()
			->where(['user_id' => Yii::$app->user->id])
			->with(['tickets.session.movie.genres', 'tickets.session.room', 'tickets.seat'])
			->orderBy(['created_at' => SORT_DESC]);
		$total = (int) (clone $query)->count();
		$orders = $query->offset($pagination['offset'])->limit($pagination['perPage'])->all();

		return $this->paginationPayload(
			array_map(static fn (Order $order): array => ApiResourceSerializer::order($order), $orders),
			$pagination['page'],
			$pagination['perPage'],
			$total,
		);
	}

	public function actionView(string $orderId): Response
	{
		$order = Order::find()
			->where(['id' => $this->uuid($orderId), 'user_id' => Yii::$app->user->id])
			->with(['tickets.session.movie.genres', 'tickets.session.room', 'tickets.seat'])
			->one();

		return $order instanceof Order
			? $this->asJson(ApiResourceSerializer::order($order))
			: $this->error('not_found', 'Order not found.', 404);
	}
}
