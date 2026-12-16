<?php

declare(strict_types=1);

namespace common\services;

use common\exceptions\SeatUnavailableException;
use common\models\Seat;
use common\models\SeatHold;
use common\models\Session;
use common\models\Ticket;
use DateTimeImmutable;
use DateTimeZone;
use Yii;
use yii\db\Expression;

final class SeatHoldService
{
	public const DURATION_SECONDS = 600;

	/**
	 * Creates or refreshes the authenticated user's holds during checkout.
	 * Reading seat availability never calls this service.
	 *
	 * @param list<string> $seatIds
	 * @return array{session: Session, seats: list<Seat>, expiresAt: string}
	 */
	public static function create(string $sessionId, array $seatIds, string $userId): array
	{
		return Yii::$app->db->transaction(static function () use ($sessionId, $seatIds, $userId): array {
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

			$expiresAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
			$expiresAt = $expiresAt->modify('+'.self::DURATION_SECONDS.' seconds');
			$expiresAtValue = $expiresAt->format('Y-m-d H:i:s');

			foreach ($seatIds as $seatId) {
				if (Ticket::find()->where(['session_id' => $sessionId, 'seat_id' => $seatId])->exists()) {
					throw new SeatUnavailableException('One or more selected seats have already been sold.');
				}

				$hold = RowLock::forUpdate(
					SeatHold::find()->where(['session_id' => $sessionId, 'seat_id' => $seatId]),
				)->one();

				if ($hold instanceof SeatHold && (string) $hold->user_id !== $userId) {
					throw new SeatUnavailableException('One or more selected seats are currently held.');
				}

				$hold ??= new SeatHold([
					'session_id' => $sessionId,
					'seat_id' => $seatId,
					'user_id' => $userId,
				]);
				$hold->user_id = $userId;
				$hold->expires_at = $expiresAtValue;

				if (!$hold->save(false)) {
					throw new SeatUnavailableException('Unable to hold the selected seats.');
				}
			}

			return [
				'session' => $session,
				'seats' => array_values(array_map(static fn ($seat): Seat => $seat, $seats)),
				'expiresAt' => $expiresAtValue,
			];
		});
	}
}
