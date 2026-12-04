<?php

declare(strict_types=1);

namespace api\controllers;

use common\models\Ticket;
use common\services\ApiResourceSerializer;
use Yii;
use yii\web\Response;

final class TicketsController extends AuthenticatedController
{
	public function actionIndex(): array
	{
		$pagination = $this->pagination();

		$query = Ticket::find()
			->innerJoin('orders', 'orders.id = tickets.order_id')
			->where(['orders.user_id' => Yii::$app->user->id])
			->with(['session.movie.genres', 'session.room', 'seat'])
			->orderBy(['tickets.created_at' => SORT_DESC]);

		if (filter_var($this->request->get('upcoming', false), FILTER_VALIDATE_BOOL)) {
			$query->joinWith('session session')->andWhere(['>=', 'session.starts_at', gmdate('Y-m-d H:i:s')]);
		}

		$total = (int) (clone $query)->count('tickets.id');
		$tickets = $query->offset($pagination['offset'])->limit($pagination['perPage'])->all();

		return $this->paginationPayload(
			array_map(static fn (Ticket $ticket): array => ApiResourceSerializer::ticket($ticket), $tickets),
			$pagination['page'],
			$pagination['perPage'],
			$total,
		);
	}

	public function actionView(string $ticketId): Response
	{
		$ticket = Ticket::find()
			->innerJoin('orders', 'orders.id = tickets.order_id')
			->where(['tickets.id' => $this->uuid($ticketId), 'orders.user_id' => Yii::$app->user->id])
			->with(['session.movie.genres', 'session.room', 'seat'])
			->one();

		return $ticket instanceof Ticket
			? $this->asJson(ApiResourceSerializer::ticket($ticket))
			: $this->error('not_found', 'Ticket not found.', 404);
	}
}
