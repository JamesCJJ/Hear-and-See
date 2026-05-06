<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

class UserFavouriteCinemasTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('user_favourite_cinemas');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');

        $this->belongsTo('Users', [
            'foreignKey' => 'user_id',
        ]);

        $this->belongsTo('CinemaSources', [
            'foreignKey' => 'cinema_source_id',
        ]);
    }
}
