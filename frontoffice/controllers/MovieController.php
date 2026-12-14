<?php

declare(strict_types=1);

namespace frontoffice\controllers;

use common\models\Genre;
use common\models\Movie;
use common\models\MovieGenre;
use common\models\Session;
use common\rbac\RbacDefinitions;
use DateTimeImmutable;
use DateTimeZone;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

final class MovieController extends Controller
{
	private const TIMEZONE = 'Europe/Lisbon';

	/** How many days ahead the movie page shows sessions for. */
	private const DAYS_AHEAD = 7;

	public function behaviors(): array
	{
		return [
			'access' => [
				'class' => AccessControl::class,
				'rules' => [
					[
						'allow' => true,
						'roles' => [RbacDefinitions::PERMISSION_FRONT_OFFICE_VIEW],
					],
				],
			],
			'verbs' => [
				'class' => VerbFilter::class,
				'actions' => [
					'*' => ['GET', 'HEAD'],
				],
			],
		];
	}

	public function actionIndex(string $q = '', string $genre = ''): string
	{
		$today = (new DateTimeImmutable('now', new DateTimeZone(self::TIMEZONE)))->format('Y-m-d');

		// Movies already released (or without a release date).
		$query = Movie::find()
			->with('genres')
			->andWhere([
				'or',
				['movies.release_date' => null],
				['<=', 'movies.release_date', $today],
			])
			->orderBy(['movies.title' => SORT_ASC]);

		if (trim($q) !== '') {
			$query->andWhere(['ilike', 'movies.title', trim($q)]);
		}

		if ($genre !== '') {
			$query->andWhere([
				'movies.id' => MovieGenre::find()
					->select('movie_genres.movie_id')
					->innerJoin('genres', 'genres.id = movie_genres.genre_id')
					->where(['genres.name' => $genre]),
			]);
		}

		return $this->render('index', [
			'movies' => $query->all(),
			'comingSoon' => Movie::find()
				->with('genres')
				->where(['>', 'release_date', $today])
				->orderBy(['release_date' => SORT_ASC])
				->all(),
			'genres' => Genre::find()
				->where(['id' => MovieGenre::find()->select('genre_id')])
				->orderBy(['name' => SORT_ASC])
				->all(),
			'q' => $q,
			'genre' => $genre,
		]);
	}

	public function actionView(string $id, string $date = ''): string
	{
		$movie = $this->findMovie($id);
		$limit = (new DateTimeImmutable('now', new DateTimeZone(self::TIMEZONE)))
			->modify('+'.self::DAYS_AHEAD.' days')
			->format('Y-m-d 00:00:00');

		$sessions = Session::findAvailable()
			->with('room')
			->andWhere(['sessions.movie_id' => $movie->id])
			->andWhere(['<', 'sessions.starts_at', $limit])
			->all();

		// Group the sessions by day (Y-m-d).
		$days = [];

		foreach ($sessions as $session) {
			$days[substr((string) $session->starts_at, 0, 10)][] = $session;
		}

		if (!array_key_exists($date, $days)) {
			$date = (string) array_key_first($days);
		}

		return $this->render('view', [
			'movie' => $movie,
			'days' => array_keys($days),
			'date' => $date,
			'sessions' => $days[$date] ?? [],
		]);
	}

	private function findMovie(string $id): Movie
	{
		$movie = $this->isUuid($id)
			? Movie::find()->with('genres')->where(['id' => $id])->one()
			: null;

		if (!$movie instanceof Movie) {
			throw new NotFoundHttpException('Filme não encontrado.');
		}

		return $movie;
	}

	private function isUuid(string $value): bool
	{
		return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value) === 1;
	}
}
