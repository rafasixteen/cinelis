<?php

use common\widgets\Button;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Movie $movie */
/** @var list<string> $days Days (Y-m-d) with sessions */
/** @var string $date Selected day */
/** @var list<common\models\Session> $sessions Sessions of the selected day */

$this->title = $movie->title;
$genres = implode(', ', array_map(static fn ($genre): string => $genre->name, $movie->genres)) ?: 'Sem género';
$today = (new DateTimeImmutable('now', new DateTimeZone('Europe/Lisbon')))->format('Y-m-d');
$tomorrow = (new DateTimeImmutable('tomorrow', new DateTimeZone('Europe/Lisbon')))->format('Y-m-d');
?>

<article class="movie-detail">
	<div class="detail-poster">
		<?= $this->render('../components/poster', ['movie' => $movie]) ?>

		<?php if ($movie->trailer_url): ?>
			<?= Button::widget([
				'tag' => 'a',
				'label' => 'Ver trailer',
				'icon' => 'play',
				'url' => $movie->trailer_url,
				'variant' => 'secondary',
				'options' => [
					'target' => '_blank',
					'rel' => 'noopener noreferrer',
				],
			]) ?>
		<?php endif ?>
	</div>
	<div class="detail-heading">
		<span class="ui-badge"><?= $days ? 'EM EXIBIÇÃO' : 'SEM SESSÕES MARCADAS' ?></span>
		<h1><?= Html::encode($movie->title) ?></h1>
		<p class="muted">
			<?= Html::encode($movie->age_rating ?: 'Sem classificação') ?>
			<span>·</span>
			<?= $movie->duration_minutes ?> min
			<span>·</span>
			<?= Html::encode($genres) ?>
			<?php if ($movie->release_date): ?>
				<span>·</span>
				<?= date('d/m/Y', strtotime($movie->release_date)) ?>
			<?php endif ?>
		</p>
	</div>
	<div class="detail-content">
		<p class="synopsis"><?= Html::encode((string) $movie->synopsis) ?></p>
		<section aria-labelledby="available-sessions">
			<h2 id="available-sessions">Sessões disponíveis</h2>

			<?php if (!$days): ?>
				<p class="muted">Ainda não há sessões marcadas para este filme.</p>
			<?php else: ?>
				<nav class="tabs" aria-label="Data da sessão">
					<?php foreach ($days as $day): ?>
						<?= Button::widget([
							'tag' => 'a',
							'label' => match ($day) {
								$today => 'Hoje',
								$tomorrow => 'Amanhã',
								default => date('d/m', strtotime($day)),
							},
							'url' => ['/movie/view', 'id' => $movie->id, 'date' => $day],
							'variant' => $day === $date ? 'primary' : 'secondary',
							'options' => ['aria-current' => $day === $date ? 'date' : null],
						]) ?>
					<?php endforeach ?>
				</nav>
				<div class="session-grid">
					<?php foreach ($sessions as $session): ?>
						<?php $time = date('H:i', strtotime($session->starts_at)); ?>
						<article class="panel session-card">
							<h3><?= $time ?></h3>
							<p class="muted">
								<?= Html::encode($session->room->name) ?>
								· <?= number_format((float) $session->price, 2, ',', ' ') ?> €
							</p>
							<?= Button::widget([
								'tag' => 'a',
								'label' => 'Escolher lugares',
								'variant' => 'secondary',
								'url' => ['/session/seats', 'id' => $session->id],
								'options' => ['aria-label' => 'Escolher lugares para '.$time],
							]) ?>
						</article>
					<?php endforeach ?>
				</div>
			<?php endif ?>
		</section>
	</div>
</article>
