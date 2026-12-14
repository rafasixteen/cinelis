<?php

use common\widgets\Button;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var list<common\models\Ticket> $tickets */
/** @var string $period */

$this->title = 'Os meus bilhetes';
?>

<div class="section-heading ticket-heading">
	<header class="page-heading">
		<h1>Os meus bilhetes</h1>
		<p>A sua próxima ida ao cinema começa aqui.</p>
	</header>
	<nav class="tabs" aria-label="Filtrar bilhetes">
		<?php foreach (['upcoming' => 'Próximos', 'past' => 'Anteriores'] as $value => $label): ?>
			<?= Button::widget([
				'tag' => 'a',
				'url' => ['/ticket/index', 'period' => $value],
				'label' => $label,
				'variant' => $period === $value ? 'primary' : 'secondary',
				'options' => ['aria-current' => $period === $value ? 'page' : null],
			]) ?>
		<?php endforeach ?>
	</nav>
</div>

<?php if (!$tickets): ?>
	<div class="empty">
		<h2><?= $period === 'past' ? 'Ainda não tem bilhetes de sessões anteriores.' : 'Não tem bilhetes para próximas sessões.' ?></h2>
		<p>Escolha um filme e compre o seu lugar.</p>
		<?= Button::widget([
			'tag' => 'a',
			'url' => ['/movie/index'],
			'label' => 'Ver filmes em exibição',
			'variant' => 'secondary',
		]) ?>
	</div>
<?php endif ?>

<div class="ticket-list">
	<?php foreach ($tickets as $ticket): ?>
		<article class="panel ticket-row">
			<div class="ticket-poster">
				<?= $this->render('../components/poster', ['movie' => $ticket->session->movie]) ?>
			</div>
			<div class="ticket-info">
				<h2><?= Html::encode($ticket->session->movie->title) ?></h2>
				<p class="muted">
					<?= date('d/m/Y · H:i', strtotime($ticket->session->starts_at)) ?>
					· <?= Html::encode($ticket->session->room->name) ?>
					· Lugar <?= Html::encode($ticket->seat->row.$ticket->seat->number) ?>
				</p>
			</div>
			<span class="ui-badge ui-badge--success">
				<?= $ticket->used_at !== null ? 'Utilizado' : ($period === 'past' ? 'Sessão anterior' : 'Válido') ?>
			</span>
			<?= Button::widget([
				'tag' => 'a',
				'label' => 'Ver bilhete',
				'url' => ['/ticket/view', 'id' => $ticket->id],
				'variant' => 'secondary',
				'options' => ['aria-label' => 'Ver bilhete de '.$ticket->session->movie->title],
			]) ?>
		</article>
	<?php endforeach ?>
</div>
