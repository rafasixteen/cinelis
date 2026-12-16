<?php

use common\widgets\Button;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var list<common\models\Session> $sessions Sessions of the selected day */
/** @var list<common\models\Movie> $movies Movies with upcoming sessions */
/** @var list<string> $days Days (Y-m-d) with sessions */
/** @var string $movie Selected movie id */
/** @var string $date Selected day */

$this->title = 'Sessões';
?>

<header class="page-heading">
	<h1>Sessões</h1>
	<p>Encontre o melhor momento para ir ao cinema.</p>
</header>
<form class="filter-form" method="get" action="<?= Url::to(['/session/index']) ?>">
	<div class="ui-field">
		<label for="session-movie">Filme</label>
		<select class="ui-select" id="session-movie" name="movie">
			<option value="">Todos os filmes</option>
			<?php foreach ($movies as $film): ?>
				<option value="<?= Html::encode($film->id) ?>" <?= $movie === $film->id ? 'selected' : '' ?>>
					<?= Html::encode($film->title) ?>
				</option>
			<?php endforeach ?>
		</select>
	</div>
	<div class="ui-field">
		<label for="session-date">Data</label>
		<select class="ui-select" id="session-date" name="date">
			<?php foreach ($days as $day): ?>
				<option value="<?= $day ?>" <?= $date === $day ? 'selected' : '' ?>>
					<?= date('d/m/Y', strtotime($day)) ?>
				</option>
			<?php endforeach ?>
		</select>
	</div>
	<button class="ui-button ui-button--secondary" type="submit">Filtrar</button>
</form>
<div class="session-list">
	<?php foreach ($sessions as $session): ?>
		<?php $time = date('H:i', strtotime($session->starts_at)); ?>
		<article class="panel">
			<div>
				<h2><?= Html::a(Html::encode($session->movie->title), ['/movie/view', 'id' => $session->movie_id]) ?></h2>
				<p class="muted">
					<?= date('d/m/Y', strtotime($session->starts_at)) ?>
					· <?= Html::encode($session->room->name) ?>
					· <?= number_format((float) $session->price, 2, ',', ' ') ?> €
				</p>
			</div>
			<strong><?= $time ?></strong>
			<?= Button::widget([
				'tag' => 'a',
				'label' => 'Escolher lugares',
				'variant' => 'secondary',
				'url' => ['/session/seats', 'id' => $session->id],
				'options' => ['aria-label' => 'Escolher lugares para '.$session->movie->title.' às '.$time],
			]) ?>
		</article>
	<?php endforeach ?>
</div>

<?php if (!$sessions): ?>
	<div class="empty">
		<h2>Sem sessões para esta pesquisa.</h2>
		<?= Html::a('Ver todas as sessões', ['/session/index'], ['class' => 'ui-button ui-button--secondary']) ?>
	</div>
<?php endif ?>
