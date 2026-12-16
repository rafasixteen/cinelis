<?php

use common\widgets\Button;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var list<common\models\Ticket> $tickets */
/** @var bool $confirmation */

$this->title = $confirmation ? 'Compra confirmada' : 'O seu bilhete';
$count = count($tickets);
?>

<header class="page-heading">
	<?php if ($confirmation): ?>
		<span class="ui-badge ui-badge--success">Compra confirmada</span>
	<?php endif ?>
	<h1><?= $confirmation ? 'O cinema espera por si.' : 'O seu bilhete' ?></h1>
	<p>
		<?php if ($confirmation): ?>
			<?= $count === 1 ? 'O seu bilhete foi emitido.' : "Os seus {$count} bilhetes foram emitidos." ?>
		<?php endif ?>
		Apresente o código à entrada da sala.
	</p>
</header>

<?php foreach ($tickets as $ticket): ?>
	<?php $seed = crc32((string) $ticket->code); ?>
	<article class="panel ticket-detail">
		<div>
			<h2><?= Html::encode($ticket->session->movie->title) ?></h2>
			<p class="muted">
				<?= date('d/m/Y · H:i', strtotime($ticket->session->starts_at)) ?>
				· <?= Html::encode($ticket->session->room->name) ?>
			</p>
			<span class="ui-badge">LUGAR <?= Html::encode($ticket->seat->row.$ticket->seat->number) ?></span>
			<p class="ticket-code"><?= Html::encode($ticket->code) ?></p>
			<p class="note">
				<?= $ticket->used_at !== null
					? 'Bilhete já utilizado'
					: number_format((float) $ticket->price, 2, ',', ' ').' €' ?>
			</p>
		</div>
		<div class="qr-wrap">
			<div class="qr" role="img" aria-label="Código do bilhete <?= Html::encode($ticket->code) ?>">
				<svg viewBox="0 0 29 29" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
					<rect width="29" height="29" fill="white"/>
					<?php for ($y = 2; $y < 27; $y++): ?>
						<?php for ($x = 2; $x < 27; $x++): ?>
							<?php $finder = ($x < 9 && $y < 9) || ($x > 19 && $y < 9) || ($x < 9 && $y > 19); ?>
							<?php if (!$finder && ((($x * 17 + $y * 13 + $x * $y + $seed) % 7) < 3)): ?>
								<rect x="<?= $x ?>" y="<?= $y ?>" width="1" height="1" fill="black"/>
							<?php endif ?>
						<?php endfor ?>
					<?php endfor ?>
					<?php foreach ([[2, 2], [20, 2], [2, 20]] as [$x, $y]): ?>
						<rect x="<?= $x ?>" y="<?= $y ?>" width="7" height="7" fill="black"/>
						<rect x="<?= $x + 1 ?>" y="<?= $y + 1 ?>" width="5" height="5" fill="white"/>
						<rect x="<?= $x + 2 ?>" y="<?= $y + 2 ?>" width="3" height="3" fill="black"/>
					<?php endforeach ?>
				</svg>
			</div>
			<p class="note"><?= Html::encode($ticket->code) ?></p>
		</div>
	</article>
<?php endforeach ?>

<div class="ticket-actions">
	<?= Button::widget([
		'tag' => 'a',
		'label' => 'Os meus bilhetes',
		'url' => ['/ticket/index'],
		'variant' => 'secondary',
	]) ?>
</div>
