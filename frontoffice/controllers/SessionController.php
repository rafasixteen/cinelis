<?php

declare(strict_types=1);

namespace frontoffice\controllers;

use common\models\Movie;
use common\models\Room;
use common\models\Seat;
use common\models\Session;
use common\rbac\RbacDefinitions;
use DateTimeImmutable;
use DateTimeZone;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

final class SessionController extends Controller
{
	private const TIMEZONE = 'Europe/Lisbon';

	/** How many days ahead the sessions page lists. */
	private const DAYS_AHEAD = 7;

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

	public function actionIndex(string $movie = '', string $date = ''): string
	{
		$limit = (new DateTimeImmutable('now', new DateTimeZone(self::TIMEZONE)))
			->modify('+'.self::DAYS_AHEAD.' days')
			->format('Y-m-d 00:00:00');
		$query = Session::findAvailable()
			->with(['movie', 'room'])
			->andWhere(['<', 'sessions.starts_at', $limit]);

		// Movies that have sessions in the period, for the filter.
		$movies = Movie::find()
			->where(['id' => (clone $query)->select('sessions.movie_id')->orderBy([])])
			->orderBy(['title' => SORT_ASC])
			->all();

		if ($movie !== '') {
			$query->andWhere(['sessions.movie_id' => $this->isUuid($movie) ? $movie : null]);
		}

		$days = [];

		foreach ($query->all() as $session) {
			$days[substr((string) $session->starts_at, 0, 10)][] = $session;
		}

		if (!array_key_exists($date, $days)) {
			$date = (string) array_key_first($days);
		}

		return $this->render('index', [
			'sessions' => $days[$date] ?? [],
			'movies' => $movies,
			'days' => array_keys($days),
			'movie' => $movie,
			'date' => $date,
		]);
	}

	public function actionSeats(string $id, string $seats = ''): string
	{
		$session = $this->findSession($id);
		$userId = Yii::$app->user->isGuest ? null : (string) Yii::$app->user->id;
		// A seat is sold (has a ticket), temporarily reserved by someone else
		// (valid seat_hold) or free. The customer's own holds count as free.
		$sold = $session->soldSeatIds();
		$held = array_values(array_diff($session->heldSeatIds($userId), $sold));
		$roomSeats = Seat::find()->where(['room_id' => $session->room_id])->indexBy('id')->all();

		$selected = array_values(array_filter(
			array_unique(explode(',', $seats)),
			static fn (string $seatId): bool => isset($roomSeats[$seatId])
				&& !in_array($seatId, $sold, true)
				&& !in_array($seatId, $held, true),
		));

		return $this->render('seats', [
			'session' => $session,
			'rows' => $this->seatRows($session->room, $roomSeats),
			'sold' => $sold,
			'held' => $held,
			'selected' => $selected,
			'freeCount' => count(array_diff(array_keys($roomSeats), $sold, $held)),
		]);
	}

	/**
	 * Seat map rows. Uses the layout drawn in the backoffice (with aisles,
	 * which are `null`) and falls back to the seats ordered by row and number.
	 *
	 * @param array<string, Seat> $seats
	 * @return list<list<Seat|null>>
	 */
	private function seatRows(Room $room, array $seats): array
	{
		$layout = is_string($room->layout) ? json_decode($room->layout, true) : $room->layout;
		$rows = [];

		if (is_array($layout) && is_array($layout['cells'] ?? null)) {
			$columns = (int) ($layout['grid']['columns'] ?? 0);

			foreach ($layout['cells'] as $cell) {
				$rows[(int) $cell['row']][(int) $cell['column']] = $seats[$cell['seatId'] ?? ''] ?? null;
				$columns = max($columns, (int) $cell['column']);
			}

			ksort($rows);

			return array_values(array_filter(
				array_map(
					static fn (array $cells): array => array_map(
						static fn (int $column) => $cells[$column] ?? null,
						range(1, max(1, $columns)),
					),
					$rows,
				),
				static fn (array $row): bool => array_filter($row) !== [],
			));
		}

		uasort($seats, static fn (Seat $a, Seat $b): int => [$a->row, $a->number] <=> [$b->row, $b->number]);

		foreach ($seats as $seat) {
			$rows[$seat->row][] = $seat;
		}

		return array_values($rows);
	}

	private function findSession(string $id): Session
	{
		$session = $this->isUuid($id)
			? Session::findAvailable()->with(['movie', 'room'])->andWhere(['sessions.id' => $id])->one()
			: null;

		if (!$session instanceof Session) {
			throw new NotFoundHttpException('Sessão não encontrada ou já não disponível.');
		}

		return $session;
	}

	private function isUuid(string $value): bool
	{
		return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value) === 1;
	}
}
