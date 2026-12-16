<?php

namespace common\models;

/**
 * This is the model class for table "sessions".
 *
 * @property string $id
 * @property string $movie_id
 * @property string $room_id
 * @property string $starts_at
 * @property float $price
 * @property string $status
 *
 * @property Movie $movie
 * @property Room $room
 * @property SeatHold[] $seatHolds
 * @property Seat[] $seats
 * @property Seat[] $seats0
 * @property Ticket[] $tickets
 */
class Session extends \yii\db\ActiveRecord
{
	/**
	 * ENUM field values
	 */
	public const STATUS_SCHEDULED = 'scheduled';
	public const STATUS_CANCELLED = 'cancelled';

	/**
	 * {@inheritdoc}
	 */
	public static function tableName()
	{
		return 'sessions';
	}

	/**
	 * {@inheritdoc}
	 */
	public function rules()
	{
		return [
			[['status'], 'default', 'value' => 'scheduled'],
			[['movie_id', 'room_id', 'starts_at', 'price'], 'required'],
			[['id', 'movie_id', 'room_id', 'status'], 'string'],
			[['starts_at'], 'date', 'format' => 'php:Y-m-d H:i:s'],
			[['price'], 'number', 'min' => 0],
			['status', 'in', 'range' => array_keys(self::optsStatus())],
			[['id'], 'unique'],
			[['movie_id'], 'exist', 'skipOnError' => true, 'targetClass' => Movie::class, 'targetAttribute' => ['movie_id' => 'id']],
			[['room_id'], 'exist', 'skipOnError' => true, 'targetClass' => Room::class, 'targetAttribute' => ['room_id' => 'id']],
		];
	}

	/**
	 * {@inheritdoc}
	 */
	public function attributeLabels()
	{
		return [
			'id' => 'ID',
			'movie_id' => 'Movie ID',
			'room_id' => 'Room ID',
			'starts_at' => 'Starts At',
			'price' => 'Price',
			'status' => 'Status',
		];
	}

	/**
	 * Gets query for [[Movie]].
	 *
	 * @return \yii\db\ActiveQuery
	 */
	public function getMovie()
	{
		return $this->hasOne(Movie::class, ['id' => 'movie_id']);
	}

	/**
	 * Gets query for [[Room]].
	 *
	 * @return \yii\db\ActiveQuery
	 */
	public function getRoom()
	{
		return $this->hasOne(Room::class, ['id' => 'room_id']);
	}

	/**
	 * Gets query for [[SeatHold]].
	 *
	 * @return \yii\db\ActiveQuery
	 */
	public function getSeatHolds()
	{
		return $this->hasMany(SeatHold::class, ['session_id' => 'id']);
	}

	/**
	 * Gets query for [[Seat]].
	 *
	 * @return \yii\db\ActiveQuery
	 */
	public function getSeats()
	{
		return $this->hasMany(Seat::class, ['id' => 'seat_id'])->viaTable('seat_holds', ['session_id' => 'id']);
	}

	/**
	 * Gets query for [[Seats0]].
	 *
	 * @return \yii\db\ActiveQuery
	 */
	public function getSeats0()
	{
		return $this->hasMany(Seat::class, ['id' => 'seat_id'])->viaTable('tickets', ['session_id' => 'id']);
	}

	/**
	 * Gets query for [[Ticket]].
	 *
	 * @return \yii\db\ActiveQuery
	 */
	public function getTickets()
	{
		return $this->hasMany(Ticket::class, ['session_id' => 'id']);
	}

	/**
	 * column status ENUM value labels
	 * @return string[]
	 */
	public static function optsStatus()
	{
		return [
			self::STATUS_SCHEDULED => 'scheduled',
			self::STATUS_CANCELLED => 'cancelled',
		];
	}

	/**
	 * @return string
	 */
	public function displayStatus()
	{
		return self::optsStatus()[$this->status];
	}

	/**
	 * @return bool
	 */
	public function isStatusScheduled()
	{
		return $this->status === self::STATUS_SCHEDULED;
	}

	public function setStatusToScheduled()
	{
		$this->status = self::STATUS_SCHEDULED;
	}

	/**
	 * @return bool
	 */
	public function isStatusCancelled()
	{
		return $this->status === self::STATUS_CANCELLED;
	}

	public function setStatusToCancelled()
	{
		$this->status = self::STATUS_CANCELLED;
	}

	/**
	 * Scheduled sessions that have not started yet.
	 * `starts_at` is stored in the cinema's local time (Europe/Lisbon).
	 */
	public static function findAvailable(): \yii\db\ActiveQuery
	{
		$now = new \DateTimeImmutable('now', new \DateTimeZone('Europe/Lisbon'));

		return self::find()
			->andWhere(['sessions.status' => self::STATUS_SCHEDULED])
			->andWhere(['>=', 'sessions.starts_at', $now->format('Y-m-d H:i:s')])
			->orderBy(['sessions.starts_at' => SORT_ASC]);
	}

	/**
	 * Seats sold for this session (a ticket exists).
	 *
	 * @return list<string>
	 */
	public function soldSeatIds(): array
	{
		return array_map('strval', Ticket::find()->select('seat_id')->where(['session_id' => $this->id])->column());
	}

	/**
	 * Seats temporarily reserved by another user during their purchase.
	 * Expired holds are ignored, so those seats become free again.
	 *
	 * @return list<string>
	 */
	public function heldSeatIds(?string $exceptUserId = null): array
	{
		$query = SeatHold::find()
			->select('seat_id')
			->where(['session_id' => $this->id])
			->andWhere(['>', 'expires_at', gmdate('Y-m-d H:i:s')]);

		if ($exceptUserId !== null) {
			$query->andWhere(['<>', 'user_id', $exceptUserId]);
		}

		return array_map('strval', $query->column());
	}

	/**
	 * Seats that cannot be chosen: sold, or held by another user.
	 *
	 * @return list<string>
	 */
	public function unavailableSeatIds(?string $userId = null): array
	{
		return array_values(array_unique([...$this->soldSeatIds(), ...$this->heldSeatIds($userId)]));
	}
}
