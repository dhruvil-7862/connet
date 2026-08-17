<?php

use yii\db\Migration;

class m000000_000000_create_sub_category_table extends Migration
{
    public function safeUp()
    {
        $this->createTable('sub_category', [
            'id' => $this->primaryKey(),
            'name' => $this->string(255)->notNull(),
            'category_id' => $this->integer()->notNull(),
            'created_at' => $this->timestamp()->null(),
            'updated_at' => $this->timestamp()->null(),
        ]);

        $this->addForeignKey(
            'fk-sub_category-category_id',
            'sub_category',
            'category_id',
            'category',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->createIndex('idx-sub_category-category_id', 'sub_category', 'category_id');
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-sub_category-category_id', 'sub_category');
        $this->dropTable('sub_category');
    }
}
