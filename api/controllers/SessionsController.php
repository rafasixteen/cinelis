<?php

declare(strict_types=1);

namespace api\controllers;

use common\models\SeatHold;
use common\models\Session;
use common\models\Ticket;
use common\services\ApiResourceSerializer;
use yii\db\Expression;
use yii\web\Response;

final class SessionsController extends ApiController
{
	public function actionView(string $sessionId): Response
	{
		$session = Session::find()
			->where(['id' => $this->uuid($sessionId)])
			->with(['movie.genres', 'room'])
			->one();

		return $session instanceof Session
			? $this->asJson(ApiResourceSerializer::session($session))
			: $this->error('not_found', 'Session not found.', 404);
	}

	public function actionSeats(string $sessionId): Response
	{
		$session = Session::find()
			->where(['id' => $this->uuid($sessionId)])
			->with(['room.seats'])
			->one();

		if (!$session instanceof Session) {
			return $this->error('not_found', 'Session not found.', 404);
		}

		// Expired holds are cleaned up while reading, but this endpoint never creates
		// a hold and never publishes MQTT. Holding starts only at checkout.
		SeatHold::deleteAll([
			'and',
			['session_id' => $session->id],
			['<=', 'expires_at', new Expression('CURRENT_TIMESTAMP')],
		]);

		$held = SeatHold::find()
			->select('seat_id')
			->where(['session_id' => $session->id])
			->column();

		$sold = Ticket::find()
			->select('seat_id')
			->where(['session_id' => $session->id])
			->column();

		$held = array_fill_keys(array_map('strval', $held), true);
		$sold = array_fill_keys(array_map('strval', $sold), true);

		$seats = array_map(
			static function ($seat) use ($held, $sold): array {
				$id = (string) $seat->id;
				$status = isset($sold[$id]) ? 'sold' : (isset($held[$id]) ? 'held' : 'available');

				return ApiResourceSerializer::seat($seat, $status);
			},
			$session->room->seats,
		);

		return $this->asJson([
			'sessionId' => (string) $session->id,
			'layout' => ApiResourceSerializer::roomLayout($session->room, $session->room->seats),
			'seats' => $seats,
		]);
	}
}
