<?php

declare(strict_types=1);

namespace common\services;

use common\exceptions\SeatUnavailableException;
use common\models\Order;
use common\models\Seat;
use common\models\SeatHold;
use common\models\Session;
use common\models\Ticket;
use Yii;
use yii\db\Expression;

final class OrderService
{
	/**
	 * Converts the current user's active holds into one order and tickets.
	 * This is the payment completion boundary for the API.
	 *
	 * @param list<string> $seatIds
	 */
	public static function create(string $sessionId, array $seatIds, string $userId): Order
	{
		$orderId = Yii::$app->db->transaction(static function () use ($sessionId, $seatIds, $userId): string {
			$session = RowLock::forUpdate(Session::find()->where(['id' => $sessionId]))->one();

			if (!$session instanceof Session || $session->status !== Session::STATUS_SCHEDULED) {
				throw new SeatUnavailableException('The session is not available.');
			}

			$seats = RowLock::forUpdate(
				Seat::find()
					->where(['id' => $seatIds, 'room_id' => $session->room_id])
					->indexBy('id'),
			)->all();

			if (count($seats) !== count($seatIds)) {
				throw new SeatUnavailableException('One or more selected seats do not belong to this session.');
			}

			SeatHold::deleteAll([
				'and',
				['session_id' => $sessionId],
				['<=', 'expires_at', new Expression('CURRENT_TIMESTAMP')],
			]);

			foreach ($seatIds as $seatId) {
				if (Ticket::find()->where(['session_id' => $sessionId, 'seat_id' => $seatId])->exists()) {
					throw new SeatUnavailableException('One or more selected seats have already been sold.');
				}

				$hold = RowLock::forUpdate(
					SeatHold::find()->where(['session_id' => $sessionId, 'seat_id' => $seatId]),
				)->one();

				if (!$hold instanceof SeatHold
					|| (string) $hold->user_id !== $userId
					|| strtotime((string) $hold->expires_at) <= time()
				) {
					throw new SeatUnavailableException('The seat hold expired or belongs to another customer.');
				}
			}

			$order = new Order([
				'user_id' => $userId,
				'total' => (float) $session->price * count($seatIds),
				'created_at' => gmdate('Y-m-d H:i:s'),
			]);

			if (!$order->save(false)) {
				throw new \RuntimeException('Unable to create the order.');
			}

			foreach ($seatIds as $seatId) {
				$ticket = new Ticket([
					'order_id' => $order->id,
					'session_id' => $sessionId,
					'seat_id' => $seatId,
					'price' => $session->price,
					'code' => 'CIN-'.strtoupper(bin2hex(random_bytes(6))),
					'created_at' => gmdate('Y-m-d H:i:s'),
				]);

				if (!$ticket->save(false)) {
					throw new \RuntimeException('Unable to create a ticket.');
				}
			}

			SeatHold::deleteAll([
				'session_id' => $sessionId,
				'seat_id' => $seatIds,
				'user_id' => $userId,
			]);

			return (string) $order->id;
		});

		$order = Order::find()->where(['id' => $orderId])->with([
			'tickets.session.movie.genres',
			'tickets.session.room',
			'tickets.seat',
		])->one();

		if (!$order instanceof Order) {
			throw new \RuntimeException('The order was created but could not be loaded.');
		}

		return $order;
	}
}
