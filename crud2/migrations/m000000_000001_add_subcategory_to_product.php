<?php

use yii\db\Migration;

class m000000_000001_add_subcategory_to_product extends Migration
{
    public function safeUp()
    {
        $this->addColumn('product', 'sub_category_id', $this->integer()->null()->after('category_id'));

        $this->addForeignKey(
            'fk-product-sub_category_id',
            'product',
            'sub_category_id',
            'sub_category',
            'id',
            'SET NULL',
            'CASCADE'
        );

        $this->createIndex('idx-product-sub_category_id', 'product', 'sub_category_id');
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-product-sub_category_id', 'product');
        $this->dropIndex('idx-product-sub_category_id', 'product');
        $this->dropColumn('product', 'sub_category_id');
    }
}
