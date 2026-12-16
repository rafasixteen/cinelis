<?php

use yii\helpers\Html;

/** @var common\models\Movie $movie */

// Illustrated poster used when the movie has no poster image.
$arts = ['sun', 'waves', 'orbit'];
$art = $arts[crc32((string) $movie->id) % count($arts)];
?>

<?php if ($movie->poster_url): ?>
	<div class="poster poster--image">
		<?= Html::img($movie->poster_url, [
			'alt' => 'Cartaz de '.$movie->title,
			'loading' => 'lazy',
		]) ?>
	</div>
<?php else: ?>
	<div
		class="poster poster--<?= $art ?>"
		role="img"
		aria-label="Cartaz ilustrado de <?= Html::encode($movie->title) ?>"
	>
		<div class="poster-art" aria-hidden="true">
			<i></i>
			<b></b>
			<span></span>
		</div>
		<div class="poster-type">
			<span>CINELIS</span>
			<strong><?= Html::encode(mb_strtoupper($movie->title)) ?></strong>
		</div>
	</div>
<?php endif ?>
