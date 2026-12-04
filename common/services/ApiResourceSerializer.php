<?php

declare(strict_types=1);

namespace common\services;

use common\models\Movie;
use common\models\Order;
use common\models\Room;
use common\models\Seat;
use common\models\Session;
use common\models\Ticket;
use common\models\User;
use DateTimeImmutable;
use DateTimeZone;
use yii\helpers\Json;

final class ApiResourceSerializer
{
	/** @return array<string, mixed> */
	public static function user(User $user, string $role = 'customer'): array
	{
		return [
			'id' => (string) $user->id,
			'name' => (string) $user->username,
			'email' => (string) $user->email,
			'role' => $role,
			'createdAt' => self::dateTime($user->created_at),
		];
	}

	/** @return array<string, mixed> */
	public static function movie(Movie $movie): array
	{
		return [
			'id' => (string) $movie->id,
			'title' => (string) $movie->title,
			'synopsis' => $movie->synopsis,
			'durationMinutes' => (int) $movie->duration_minutes,
			'releaseDate' => $movie->release_date !== null ? (string) $movie->release_date : null,
			'ageRating' => $movie->age_rating,
			'posterUrl' => $movie->poster_url,
			'trailerUrl' => $movie->trailer_url,
			'genres' => array_values(array_map(
				static fn ($genre): string => (string) $genre->name,
				$movie->genres,
			)),
		];
	}

	/** @return array{id: string, name: string} */
	public static function room(Room $room): array
	{
		return [
			'id' => (string) $room->id,
			'name' => (string) $room->name,
		];
	}

	/** @return array<string, mixed> */
	public static function sessionSummary(Session $session): array
	{
		return [
			'id' => (string) $session->id,
			'startsAt' => self::dateTime($session->starts_at),
			'price' => (float) $session->price,
			'status' => (string) $session->status,
			'room' => self::room($session->room),
		];
	}

	/** @return array<string, mixed> */
	public static function session(Session $session): array
	{
		return [
			'id' => (string) $session->id,
			'movie' => self::movie($session->movie),
			'room' => self::room($session->room),
			'startsAt' => self::dateTime($session->starts_at),
			'price' => (float) $session->price,
			'status' => (string) $session->status,
		];
	}

	/** @return array{id: string, row: string, number: int, status?: string} */
	public static function seat(Seat $seat, ?string $status = null): array
	{
		$payload = [
			'id' => (string) $seat->id,
			'row' => (string) $seat->row,
			'number' => (int) $seat->number,
		];

		if ($status !== null) {
			$payload['status'] = $status;
		}

		return $payload;
	}

	/** @return array<string, mixed> */
	public static function ticket(Ticket $ticket): array
	{
		return [
			'id' => (string) $ticket->id,
			'orderId' => (string) $ticket->order_id,
			'session' => self::sessionSummary($ticket->session),
			'seat' => self::seat($ticket->seat),
			'price' => (float) $ticket->price,
			'code' => (string) $ticket->code,
			'createdAt' => self::dateTime($ticket->created_at),
			'usedAt' => $ticket->used_at !== null ? self::dateTime($ticket->used_at) : null,
		];
	}

	/** @return array<string, mixed> */
	public static function order(Order $order): array
	{
		return [
			'id' => (string) $order->id,
			'total' => (float) $order->total,
			'createdAt' => self::dateTime($order->created_at),
			'tickets' => array_values(array_map(
				static fn (Ticket $ticket): array => self::ticket($ticket),
				$order->tickets,
			)),
		];
	}

	/** @param array<string, mixed> $layout @param list<Seat> $seats */
	public static function roomLayout(Room $room, array $seats): array
	{
		$layout = is_array($room->layout)
			? $room->layout
			: (is_string($room->layout) && $room->layout !== '' ? Json::decode($room->layout) : []);
		$layout = is_array($layout) ? $layout : [];
		$grid = is_array($layout['grid'] ?? null) ? $layout['grid'] : [];
		$gridRows = max(1, (int) ($grid['rows'] ?? 1));
		$gridColumns = max(1, (int) ($grid['columns'] ?? 1));
		$seatByCoordinate = [];

		foreach ($seats as $seat) {
			$seatByCoordinate[strtoupper((string) $seat->row).':'.(int) $seat->number] = $seat;
		}

		$layoutSeats = [];
		$elements = [];
		foreach ($layout['cells'] ?? [] as $cell) {
			if (!is_array($cell)) {
				continue;
			}

			$x = max(0, (int) ($cell['column'] ?? 1) - 1);
			$y = max(0, (int) ($cell['row'] ?? 1) - 1);
			$type = (string) ($cell['type'] ?? 'empty');

			if ($type === 'seat') {
				$seat = $seatByCoordinate[self::rowName((int) ($cell['row'] ?? 1)).':'.(int) ($cell['column'] ?? 1)] ?? null;

				if ($seat !== null) {
					$layoutSeats[] = ['seatId' => (string) $seat->id, 'x' => $x, 'y' => $y];
				}
			} elseif ($type === 'aisle') {
				$elements[] = ['type' => 'aisle', 'x' => $x, 'y' => $y, 'width' => 1, 'height' => 1];
			}
		}

		$screen = is_array($layout['screen'] ?? null) ? $layout['screen'] : [];
		$elements[] = [
			'type' => 'screen',
			'x' => max(0, (int) ($screen['column'] ?? 0)),
			'y' => max(0, (int) ($screen['row'] ?? 0)),
			'width' => max(1, (int) ($screen['columnSpan'] ?? $gridColumns)),
			'height' => max(1, (int) ($screen['rowSpan'] ?? 1)),
		];

		foreach (['entrances' => 'entrance', 'exits' => 'exit'] as $key => $type) {
			foreach ($layout[$key] ?? [] as $marker) {
				if (!is_array($marker)) {
					continue;
				}

				$elements[] = [
					'type' => $type,
					'x' => max(0, (int) ($marker['column'] ?? 0)),
					'y' => max(0, (int) ($marker['row'] ?? 0)),
					'width' => 1,
					'height' => 1,
				];
			}
		}

		return [
			'version' => 1,
			'grid' => ['columns' => $gridColumns, 'rows' => $gridRows],
			'seats' => $layoutSeats,
			'elements' => $elements,
		];
	}

	private static function rowName(int $row): string
	{
		return $row <= 26 ? chr(64 + $row) : 'R'.$row;
	}

	private static function dateTime(mixed $value): string
	{
		if ($value instanceof DateTimeImmutable) {
			$date = $value;
		} elseif (is_numeric($value)) {
			$date = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->setTimestamp((int) $value);
		} else {
			$date = new DateTimeImmutable((string) $value, new DateTimeZone('UTC'));
		}

		return $date->setTimezone(new DateTimeZone('UTC'))->format(DATE_ATOM);
	}
}
