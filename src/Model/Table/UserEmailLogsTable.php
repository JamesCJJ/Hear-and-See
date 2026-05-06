<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class UserEmailLogsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('user_email_logs');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Users', [
            'foreignKey' => 'user_id',
            'joinType' => 'LEFT',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('user_id')
            ->allowEmptyString('user_id');

        $validator
            ->scalar('email_type')
            ->maxLength('email_type', 50)
            ->requirePresence('email_type', 'create')
            ->notEmptyString('email_type');

        $validator
            ->scalar('fingerprint')
            ->maxLength('fingerprint', 191)
            ->requirePresence('fingerprint', 'create')
            ->notEmptyString('fingerprint');

        $validator
            ->email('recipient_email')
            ->requirePresence('recipient_email', 'create')
            ->notEmptyString('recipient_email');

        $validator
            ->scalar('subject')
            ->maxLength('subject', 255)
            ->requirePresence('subject', 'create')
            ->notEmptyString('subject');

        $validator
            ->scalar('status')
            ->maxLength('status', 20)
            ->requirePresence('status', 'create')
            ->notEmptyString('status');

        $validator
            ->scalar('error_message')
            ->allowEmptyString('error_message');

        return $validator;
    }
}
