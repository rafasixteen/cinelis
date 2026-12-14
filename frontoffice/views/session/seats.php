<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var common\models\Session $session */
/** @var list<list<common\models\Seat|null>> $rows Seat map; null is an aisle */
/** @var list<string> $sold Ids of seats with a ticket */
/** @var list<string> $held Ids of seats temporarily reserved by another customer */
/** @var list<string> $selected Ids of the seats chosen so far */
/** @var int $freeCount How many seats can still be chosen */

$this->title = 'Escolha os seus lugares';
$price = (float) $session->price;
$money = static fn (float $amount): string => number_format($amount, 2, ',', ' ').' €';
$labels = [];

foreach ($rows as $row) {
	foreach ($row as $seat) {
		if ($seat !== null && in_array((string) $seat->id, $selected, true)) {
			$labels[] = $seat->row.$seat->number;
		}
	}
}
$error = Yii::$app->session->getFlash('error');
?>

<header class="page-heading">
	<h1>Escolha os seus lugares</h1>
	<p>
		<?= Html::encode($session->movie->title) ?>
		· <?= date('d/m/Y · H:i', strtotime($session->starts_at)) ?>
		· <?= Html::encode($session->room->name) ?>
	</p>
</header>
<?php if ($error): ?>
	<p class="notice" role="alert"><?= Html::encode($error) ?></p>
<?php endif ?>
<?php if ($rows && $freeCount === 0): ?>
	<p class="notice" role="status">Esta sessão está esgotada: não há lugares disponíveis.</p>
<?php endif ?>
<?= $this->render('../components/steps', ['step' => 1]) ?>
<div
	class="seat-layout"
	data-seat-picker
	data-price="<?= $price ?>"
	data-checkout-url="<?= Url::to(['/checkout/index', 'session' => $session->id]) ?>"
>
	<section class="seat-stage" aria-label="Escolha de lugares">
		<div class="screen" aria-hidden="true">ECRÃ</div>
		<div class="seat-scroll" tabindex="0" aria-label="Mapa de lugares, desloque horizontalmente se necessário">
			<div class="seat-map">
				<?php if (!$rows): ?>
					<p class="muted">Esta sala ainda não tem lugares configurados.</p>
				<?php endif ?>

				<?php foreach ($rows as $row): ?>
					<?php $first = current(array_filter($row)); ?>
					<div class="seat-row" style="grid-template-columns: 16px repeat(<?= count($row) ?>, var(--seat-size))">
						<span class="row-label" aria-hidden="true"><?= Html::encode($first->row) ?></span>

						<?php foreach ($row as $seat): ?>
							<?php if ($seat === null): ?>
								<span aria-hidden="true"></span>
								<?php continue ?>
							<?php endif ?>

							<?php
							$isSold = in_array((string) $seat->id, $sold, true);
							$isHeld = in_array((string) $seat->id, $held, true);
							$occupied = $isSold || $isHeld;
							$isSelected = in_array((string) $seat->id, $selected, true);
							$state = $isSold ? ', vendido' : ($isHeld ? ', reservado' : '');
							?>
							<button
								type="button"
								class="seat <?= $isSold ? 'is-occupied' : ($isHeld ? 'is-occupied is-held' : '') ?>"
								data-seat="<?= Html::encode($seat->id) ?>"
								data-label="<?= Html::encode($seat->row.$seat->number) ?>"
								data-number="<?= $seat->number ?>"
								aria-label="Fila <?= Html::encode($seat->row) ?>, lugar <?= $seat->number ?><?= $state ?>"
								aria-pressed="<?= $isSelected ? 'true' : 'false' ?>"
								<?= $occupied ? 'disabled' : '' ?>
							>
								<?= $isSold ? '×' : ($isHeld ? '•' : ($isSelected ? '✓' : $seat->number)) ?>
							</button>
						<?php endforeach ?>
					</div>
				<?php endforeach ?>
			</div>
		</div>
		<div class="seat-legend">
			<span><i></i> Livre</span>
			<span><i class="is-occupied is-held">•</i> Reservado</span>
			<span><i class="is-occupied">×</i> Vendido</span>
			<span><i class="is-selected">✓</i> Selecionado</span>
		</div>
		<div class="seat-zoom">
			<span class="muted">Amplie para escolher.</span>
			<div>
				<button type="button" class="icon-button" data-seat-zoom="out" aria-label="Reduzir mapa">−</button>
				<button type="button" class="icon-button" data-seat-zoom="in" aria-label="Ampliar mapa">+</button>
			</div>
		</div>
	</section>
	<aside class="panel selection">
		<h2>A sua seleção</h2>
		<p data-seat-summary aria-live="polite">
			<?php if ($labels): ?>
				Lugares <?= Html::encode(implode(', ', $labels)) ?>
				<br>
				<?= count($labels) ?> <?= count($labels) === 1 ? 'bilhete' : 'bilhetes' ?> × <?= $money($price) ?>
			<?php else: ?>
				Selecione pelo menos um lugar.
			<?php endif ?>
		</p>
		<div class="total">
			<span>Total</span>
			<strong data-seat-total><?= $money(count($labels) * $price) ?></strong>
		</div>
		<a
			class="ui-button ui-button--primary"
			data-seat-continue
			aria-disabled="<?= $labels ? 'false' : 'true' ?>"
			href="<?= Url::to(['/checkout/index', 'session' => $session->id, 'seats' => implode(',', $selected)]) ?>"
		>
			Continuar para pagamento
		</a>
		<p class="note">
			<?= Yii::$app->user->isGuest
				? 'Para comprar, inicie sessão ou crie uma conta no passo seguinte.'
				: 'Ao continuar, os lugares ficam reservados para si durante 10 minutos.' ?>
		</p>
	</aside>
</div>
