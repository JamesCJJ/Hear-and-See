<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class CinemaSourcesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('cinema_sources');
        $this->setDisplayField('cinema_name');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');
        $this->hasMany('MovieSessions', [
            'foreignKey' => 'cinema_source_id',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->scalar('chain')
            ->maxLength('chain', 50)
            ->requirePresence('chain', 'create')
            ->notEmptyString('chain');

        $validator
            ->scalar('cinema')
            ->maxLength('cinema', 255)
            ->requirePresence('cinema', 'create')
            ->notEmptyString('cinema');

        $validator
            ->scalar('cinema_name')
            ->maxLength('cinema_name', 255)
            ->requirePresence('cinema_name', 'create')
            ->notEmptyString('cinema_name');

        $validator
            ->scalar('source_mode')
            ->maxLength('source_mode', 20)
            ->allowEmptyString('source_mode')
            ->inList('source_mode', ['client_api', 'public_page', 'manual']);

        $validator
            ->scalar('cinema_sessions_url')
            ->allowEmptyString('cinema_sessions_url');

        return $validator;
    }
}
