<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class MovieSessionsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('movie_sessions');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Movies', [
            'foreignKey' => 'movie_id',
            'joinType' => 'INNER',
        ]);

        $this->belongsTo('CinemaSources', [
            'foreignKey' => 'cinema_source_id',
            'joinType' => 'INNER',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('movie_id')
            ->requirePresence('movie_id', 'create')
            ->notEmptyString('movie_id');

        $validator
            ->integer('cinema_source_id')
            ->requirePresence('cinema_source_id', 'create')
            ->notEmptyString('cinema_source_id');

        $validator
            ->scalar('caption_type')
            ->maxLength('caption_type', 100)
            ->requirePresence('caption_type', 'create')
            ->notEmptyString('caption_type');

        $validator
            ->dateTime('session_start')
            ->requirePresence('session_start', 'create')
            ->notEmptyDateTime('session_start');

        return $validator;
    }
}
