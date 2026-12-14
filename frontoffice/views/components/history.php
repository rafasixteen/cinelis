<?php

use yii\helpers\Html;

/** @var list<common\models\Order> $orders */

$money = static fn (float $amount): string => number_format($amount, 2, ',', ' ').' €';
// Orders are stored in UTC; show them in the cinema's time zone.
$day = static fn (string $createdAt): string => (new DateTimeImmutable($createdAt, new DateTimeZone('UTC')))
	->setTimezone(new DateTimeZone('Europe/Lisbon'))
	->format('d/m/Y');
$titles = static fn ($order): string => implode(', ', array_unique(array_map(
	static fn ($ticket): string => $ticket->session->movie->title,
	$order->tickets,
)));
$plural = static fn (int $count): string => $count.' '.($count === 1 ? 'bilhete' : 'bilhetes');
$ticketCount = array_sum(array_map(static fn ($order): int => count($order->tickets), $orders));
?>

<?php if (!$orders): ?>
	<p class="muted">Ainda não fez nenhuma compra.</p>
<?php else: ?>
	<div class="table-wrap">
		<table class="history-table">
			<caption class="sr-only">Histórico de compras</caption>
			<thead>
				<tr>
					<th scope="col">Data</th>
					<th scope="col">Filme / bilhetes</th>
					<th scope="col">Total</th>
					<th scope="col">Estado</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($orders as $order): ?>
					<tr>
						<td><?= $day((string) $order->created_at) ?></td>
						<td><?= Html::encode($titles($order)) ?> · <?= $plural(count($order->tickets)) ?></td>
						<td><?= $money((float) $order->total) ?></td>
						<td>
							<?= Html::a(
								'<span class="ui-badge ui-badge--success">Pago</span>',
								['/checkout/confirmation', 'order' => $order->id],
								['aria-label' => 'Ver bilhetes desta compra'],
							) ?>
						</td>
					</tr>
				<?php endforeach ?>
			</tbody>
		</table>
	</div>
	<div class="history-cards">
		<?php foreach ($orders as $order): ?>
			<article class="panel">
				<div>
					<h3><?= Html::a(Html::encode($titles($order)), ['/checkout/confirmation', 'order' => $order->id]) ?></h3>
					<p class="muted"><?= $day((string) $order->created_at) ?> · <?= $plural(count($order->tickets)) ?></p>
				</div>
				<span><?= $money((float) $order->total) ?></span>
			</article>
		<?php endforeach ?>
	</div>
	<p class="note history-count">
		<?= count($orders) ?> <?= count($orders) === 1 ? 'compra' : 'compras' ?> · <?= $plural($ticketCount) ?>
	</p>
<?php endif ?>
