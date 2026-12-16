<?php

declare(strict_types=1);

namespace frontoffice\controllers;

use common\models\Ticket;
use DateTimeImmutable;
use DateTimeZone;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/** The signed-in customer's own tickets. */
final class TicketController extends Controller
{
	private const TIMEZONE = 'Europe/Lisbon';

	public function behaviors(): array
	{
		return [
			'access' => [
				'class' => AccessControl::class,
				'rules' => [
					[
						'allow' => true,
						'roles' => ['@'],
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

	public function actionIndex(string $period = 'upcoming'): string
	{
		$period = $period === 'past' ? 'past' : 'upcoming';
		$now = (new DateTimeImmutable('now', new DateTimeZone(self::TIMEZONE)))->format('Y-m-d H:i:s');

		$query = Ticket::find()
			->alias('ticket')
			->joinWith(['order', 'session'])
			->with(['session.movie', 'session.room', 'seat'])
			->where(['orders.user_id' => Yii::$app->user->id]);

		if ($period === 'past') {
			$query->andWhere(['<', 'sessions.starts_at', $now])->orderBy(['sessions.starts_at' => SORT_DESC]);
		} else {
			$query->andWhere(['>=', 'sessions.starts_at', $now])->orderBy(['sessions.starts_at' => SORT_ASC]);
		}

		return $this->render('index', [
			'tickets' => $query->all(),
			'period' => $period,
		]);
	}

	public function actionView(string $id): string
	{
		$ticket = preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id) === 1
			? Ticket::find()
				->alias('ticket')
				->joinWith('order')
				->with(['session.movie', 'session.room', 'seat'])
				->where(['ticket.id' => $id, 'orders.user_id' => Yii::$app->user->id])
				->one()
			: null;

		if (!$ticket instanceof Ticket) {
			throw new NotFoundHttpException('Bilhete não encontrado.');
		}

		return $this->render('view', [
			'tickets' => [$ticket],
			'confirmation' => false,
		]);
	}
}
