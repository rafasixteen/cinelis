<?php

declare(strict_types=1);

namespace frontoffice\controllers;

use common\exceptions\SeatUnavailableException;
use common\models\Order;
use common\models\Seat;
use common\models\SeatHold;
use common\models\Session;
use common\services\OrderService;
use common\services\SeatEventPublisher;
use common\services\SeatHoldService;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Purchase flow: summary (GET) and order creation (POST).
 *
 * Buying requires a customer account, because orders belong to a user.
 * Seats are held and turned into an order with the same shared services
 * the API uses.
 */
final class CheckoutController extends Controller
{
	private const UNAVAILABLE = 'Um ou mais lugares já não estão disponíveis. Escolha novamente.';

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
					'index' => ['GET', 'HEAD', 'POST'],
					'confirmation' => ['GET', 'HEAD'],
				],
			],
		];
	}

	/**
	 * GET: reserves the chosen seats (seat_holds) for SeatHoldService::DURATION_SECONDS
	 * and shows the payment step. If the customer does not pay in time,
	 * the hold expires and the seats are free again.
	 *
	 * POST: pays. OrderService turns the customer's still-valid holds into
	 * an order and tickets; an expired hold makes the purchase fail.
	 */
	public function actionIndex(string $session = '', string $seats = ''): string|Response
	{
		$request = Yii::$app->request;
		$userId = (string) Yii::$app->user->id;

		if ($request->isPost) {
			$session = (string) $request->post('session', '');
			$seats = (string) $request->post('seats', '');
		}

		$model = $this->findSession($session);
		$seatIds = array_values(array_unique(array_filter(explode(',', $seats), $this->isUuid(...))));

		if ($seatIds === []) {
			Yii::$app->session->setFlash('error', 'Selecione pelo menos um lugar.');

			return $this->redirect(['/session/seats', 'id' => $model->id]);
		}

		return $request->isPost
			? $this->pay($model, $seatIds, $userId)
			: $this->hold($model, $seatIds, $userId);
	}

	/** @param list<string> $seatIds */
	private function hold(Session $session, array $seatIds, string $userId): string|Response
	{
		// Release this customer's holds on seats they no longer want.
		SeatHold::deleteAll([
			'and',
			['session_id' => $session->id, 'user_id' => $userId],
			['not in', 'seat_id', $seatIds],
		]);

		try {
			$hold = SeatHoldService::create((string) $session->id, $seatIds, $userId);
		} catch (SeatUnavailableException) {
			Yii::$app->session->setFlash('error', self::UNAVAILABLE);

			return $this->redirect(['/session/seats', 'id' => $session->id, 'seats' => implode(',', $seatIds)]);
		}

		SeatEventPublisher::publish((string) $session->id, 'seat.held', $seatIds, $hold['expiresAt']);

		usort($hold['seats'], static fn (Seat $a, Seat $b): int => [$a->row, $a->number] <=> [$b->row, $b->number]);

		return $this->render('index', [
			'session' => $session,
			'seats' => $hold['seats'],
			'expiresAt' => $hold['expiresAt'],
		]);
	}

	/** @param list<string> $seatIds */
	private function pay(Session $session, array $seatIds, string $userId): Response
	{
		try {
			$order = OrderService::create((string) $session->id, $seatIds, $userId);
		} catch (SeatUnavailableException) {
			Yii::$app->session->setFlash(
				'error',
				'A reserva dos lugares expirou ou um lugar deixou de estar disponível. Escolha novamente.',
			);

			return $this->redirect(['/session/seats', 'id' => $session->id]);
		}

		SeatEventPublisher::publish((string) $session->id, 'seat.sold', $seatIds);

		return $this->redirect(['/checkout/confirmation', 'order' => $order->id]);
	}

	public function actionConfirmation(string $order): string
	{
		$model = $this->isUuid($order)
			? Order::find()
				->where(['id' => $order, 'user_id' => Yii::$app->user->id])
				->with(['tickets.session.movie', 'tickets.session.room', 'tickets.seat'])
				->one()
			: null;

		if (!$model instanceof Order) {
			throw new NotFoundHttpException('Compra não encontrada.');
		}

		return $this->render('/ticket/view', [
			'tickets' => $model->tickets,
			'confirmation' => true,
		]);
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
