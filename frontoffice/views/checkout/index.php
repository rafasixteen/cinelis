<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var common\models\Session $session */
/** @var list<common\models\Seat> $seats */
/** @var string $expiresAt When the seat hold ends (UTC, Y-m-d H:i:s) */

$this->title = 'Resumo da compra';
$heldUntil = (new DateTimeImmutable($expiresAt, new DateTimeZone('UTC')))
	->setTimezone(new DateTimeZone('Europe/Lisbon'))
	->format('H:i');
$price = (float) $session->price;
$total = count($seats) * $price;
$money = static fn (float $amount): string => number_format($amount, 2, ',', ' ').' €';
$labels = array_map(static fn ($seat): string => $seat->row.$seat->number, $seats);
$seatIds = array_map(static fn ($seat): string => (string) $seat->id, $seats);
?>

<header class="page-heading">
	<h1>Resumo da compra</h1>
	<p>2 de 3 · Confirme os detalhes e escolha como pagar.</p>
</header>
<p class="notice notice--info" role="status">
	Os seus lugares estão reservados até às <strong><?= $heldUntil ?></strong>.
	Se não concluir o pagamento até lá, voltam a ficar disponíveis para outros clientes.
</p>
<div class="checkout-grid">
	<section class="panel order-summary">
		<div class="order-movie">
			<div class="order-poster">
				<?= $this->render('../components/poster', ['movie' => $session->movie]) ?>
			</div>
			<div>
				<h2><?= Html::encode($session->movie->title) ?></h2>
				<p class="muted">
					<?= date('d/m/Y · H:i', strtotime($session->starts_at)) ?>
					<br>
					<?= Html::encode($session->room->name) ?>
					· Lugares <?= $labels ? Html::encode(implode(', ', $labels)) : 'por selecionar' ?>
					<br>
					<?= count($seats) ?> <?= count($seats) === 1 ? 'bilhete' : 'bilhetes' ?> × <?= $money($price) ?>
				</p>
			</div>
		</div>
		<div class="total">
			<span>Total</span>
			<strong><?= $money($total) ?></strong>
		</div>
		<?= Html::a(
			'Alterar lugares',
			['/session/seats', 'id' => $session->id, 'seats' => implode(',', $seatIds)],
			['class' => 'text-link'],
		) ?>
	</section>
	<section class="panel payment">
		<h2>Pagamento</h2>
		<form method="post" action="<?= Url::to(['/checkout/index']) ?>">
			<?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->getCsrfToken()) ?>
			<?= Html::hiddenInput('session', $session->id) ?>
			<?= Html::hiddenInput('seats', implode(',', $seatIds)) ?>
			<div class="ui-field">
				<label for="payment-method">Método de pagamento</label>
				<select class="ui-select" id="payment-method" name="method" data-payment-method>
					<option value="mbway">MB WAY</option>
					<option value="card">Cartão bancário</option>
				</select>
			</div>
			<div class="ui-field" data-payment-phone>
				<label for="payment-phone">Número de telemóvel</label>
				<input class="ui-input" id="payment-phone" type="tel" autocomplete="tel" placeholder="912 345 678">
			</div>
			<div class="ui-field" data-payment-card hidden>
				<label for="payment-card">Número do cartão</label>
				<input class="ui-input" id="payment-card" inputmode="numeric" autocomplete="off" placeholder="0000 0000 0000 0000">
			</div>
			<p class="note">O pagamento é simulado: a compra e os bilhetes ficam guardados, mas não é cobrado qualquer valor.</p>
			<button class="ui-button ui-button--primary" type="submit" <?= !$seats ? 'disabled' : '' ?>>
				Pagar <?= $money($total) ?>
			</button>
		</form>
	</section>
</div>
