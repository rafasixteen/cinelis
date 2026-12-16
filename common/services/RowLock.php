<?php

declare(strict_types=1);

namespace common\services;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Row locking for ActiveRecord queries.
 *
 * Yii 2.0 has no `forUpdate()` on queries, so this appends `FOR UPDATE` to
 * the generated SQL. Use it only inside a database transaction: the selected
 * rows stay locked until the transaction commits or rolls back.
 */
final class RowLock
{
	public static function forUpdate(ActiveQuery $query): ActiveQuery
	{
		$command = $query->createCommand();

		/** @var class-string<ActiveRecord> $modelClass */
		$modelClass = $query->modelClass;
		$locked = $modelClass::findBySql($command->getSql().' FOR UPDATE', $command->params);
		$locked->indexBy = $query->indexBy;

		return $locked;
	}
}
