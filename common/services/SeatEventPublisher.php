<?php

declare(strict_types=1);

namespace common\services;

use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;
use Yii;

final class SeatEventPublisher
{
	/**
	 * Builds the MQTT topic used for seat events belonging to a session.
	 *
	 * Consumers can use this helper to subscribe to the exact topic published
	 * by the API without duplicating the topic structure.
	 */
	public static function topic(string $sessionId): string
	{
		return 'cinelis/sessions/'.trim($sessionId).'/seats';
	}

	/**
	 * Publishes one session-level event after its database transaction commits.
	 * MQTT failures are logged because the database remains the source of truth.
	 * Clients must refresh the seat snapshot after reconnecting.
	 *
	 * @param list<string> $seatIds
	 */
	public static function publish(string $sessionId, string $event, array $seatIds, ?string $expiresAt = null): void
	{
		$host = trim((string) ($_ENV['MQTT_HOST'] ?? ''));
		$port = filter_var($_ENV['MQTT_PORT'] ?? null, FILTER_VALIDATE_INT);
		$username = (string) ($_ENV['MQTT_USERNAME'] ?? '');
		$password = (string) ($_ENV['MQTT_PASSWORD'] ?? '');

		if ($host === '' || $port === false || $port < 1 || $username === '' || $password === '') {
			Yii::warning('MQTT connection settings or credentials are not configured; seat event was not published.', __METHOD__);

			return;
		}

		$client = new MqttClient(
			$host,
			$port,
			'cinelis-api-'.bin2hex(random_bytes(6)),
		);

		$settings = (new ConnectionSettings())
			->setUsername($username)
			->setPassword($password);

		$payload = [
			'event' => $event,
			'sessionId' => $sessionId,
			'seatIds' => array_values($seatIds),
			'occurredAt' => gmdate(DATE_ATOM),
		];

		if ($expiresAt !== null) {
			$payload['expiresAt'] = $expiresAt;
		}

		try {
			$client->connect($settings, true);
			$client->publish(
				self::topic($sessionId),
				json_encode($payload, JSON_THROW_ON_ERROR),
				MqttClient::QOS_AT_LEAST_ONCE,
			);
			$client->disconnect();
		} catch (\Throwable $error) {
			Yii::error([
				'event' => 'seat_event_publish_failed',
				'sessionId' => $sessionId,
				'eventName' => $event,
				'error' => $error->getMessage(),
			], __METHOD__);

			try {
				$client->disconnect();
			} catch (\Throwable) {
				// The original publish error is the useful diagnostic.
			}
		}
	}
}
