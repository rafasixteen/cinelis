<?php

declare(strict_types=1);

namespace api\controllers;

use common\models\Movie;
use common\models\Session;
use common\services\ApiResourceSerializer;
use yii\db\Expression;
use yii\web\Response;

final class MoviesController extends ApiController
{
	public function actionIndex(): array
	{
		$pagination = $this->pagination();
		$query = Movie::find()->with('genres')->joinWith('genres', false);
		$q = trim((string) $this->request->get('q', ''));
		$genre = trim((string) $this->request->get('genre', ''));

		if ($q !== '') {
			$query->andWhere(['ilike', 'movies.title', '%'.$q.'%']);
		}

		if ($genre !== '') {
			$query->andWhere(['ilike', 'genres.name', '%'.$genre.'%']);
		}

		$total = (int) (clone $query)->select(new Expression('COUNT(DISTINCT movies.id)'))->scalar();
		$movies = $query
			->select('movies.*')
			->distinct()
			->orderBy(['title' => SORT_ASC])
			->offset($pagination['offset'])
			->limit($pagination['perPage'])
			->all();

		return $this->paginationPayload(
			array_map(static fn (Movie $movie): array => ApiResourceSerializer::movie($movie), $movies),
			$pagination['page'],
			$pagination['perPage'],
			$total,
		);
	}

	public function actionView(string $movieId): Response
	{
		$movie = Movie::find()->where(['id' => $this->uuid($movieId)])->with('genres')->one();

		return $movie instanceof Movie
			? $this->asJson(ApiResourceSerializer::movie($movie))
			: $this->error('not_found', 'Movie not found.', 404);
	}

	public function actionSessions(string $movieId): Response|array
	{
		$movieId = $this->uuid($movieId);

		if (!Movie::find()->where(['id' => $movieId])->exists()) {
			return $this->error('not_found', 'Movie not found.', 404);
		}

		$query = Session::find()
			->where(['movie_id' => $movieId])
			->andWhere(['status' => Session::STATUS_SCHEDULED])
			->with('room')
			->orderBy(['starts_at' => SORT_ASC]);

		$date = trim((string) $this->request->get('date', ''));

		if ($date !== '') {
			if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $date) !== 1) {
				return $this->validationError(['date' => ['Date must use the YYYY-MM-DD format.']]);
			}

			$query->andWhere(['>=', 'starts_at', $date.' 00:00:00'])
				->andWhere(['<', 'starts_at', date('Y-m-d H:i:s', strtotime($date.' +1 day'))]);
		}

		return array_map(
			static fn (Session $session): array => ApiResourceSerializer::sessionSummary($session),
			$query->all(),
		);
	}
}
