<?php

use yii\db\Migration;

class m261204_120000_create_api_tokens_table extends Migration
{
	public function safeUp()
	{
		$this->createTable('api_tokens', [
			'id' => $this->db->getSchema()
				->createColumnSchemaBuilder('UUID')
				->notNull()
				->defaultExpression('uuidv7()'),
			'user_id' => $this->db->getSchema()
				->createColumnSchemaBuilder('UUID')
				->notNull(),
			'token_hash' => $this->string(64)->notNull()->unique(),
			'expires_at' => $this->timestamp()->notNull(),
			'revoked_at' => $this->timestamp(),
			'created_at' => $this->timestamp()->notNull(),
		]);

		$this->addPrimaryKey('pk_api_tokens_id', 'api_tokens', 'id');

		$this->addForeignKey(
			'fk_api_tokens_user_id',
			'api_tokens',
			'user_id',
			'{{%user}}',
			'id',
			'CASCADE',
		);

		$this->createIndex('idx_api_tokens_user_id', 'api_tokens', 'user_id');
		$this->createIndex('idx_api_tokens_expires_at', 'api_tokens', 'expires_at');
	}

	public function safeDown()
	{
		$this->dropTable('api_tokens');
	}
}
