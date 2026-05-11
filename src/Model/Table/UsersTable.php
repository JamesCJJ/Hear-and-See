<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\User;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class UsersTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('users');
        $this->setDisplayField('email');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('CinemaSources', ['foreignKey' => 'cinema_source_id']);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->scalar('name')
            ->maxLength('name', 255)
            ->requirePresence('name', 'create')
            ->notEmptyString('name', 'Please enter your name');

        $validator
            ->email('email')
            ->requirePresence('email', 'create')
            ->notEmptyString('email', 'Please enter an email');

        $validator
            ->scalar('password')
            ->minLength('password', 6, 'Password must be at least 6 characters long')
            ->requirePresence('password', 'create')
            ->notEmptyString('password', 'Please enter a password');

        $validator
            ->scalar('role')
            ->maxLength('role', 20)
            ->allowEmptyString('role')
            ->inList('role', ['user', 'admin', 'cinema'], 'Role must be user, admin or cinema');

        return $validator;
    }

    public function beforeSave(\Cake\Event\EventInterface $event, User $entity, \ArrayObject $options): void
    {
        if ($entity->isDirty('password')) {
            $entity->password = password_hash((string)$entity->password, PASSWORD_DEFAULT);
        }
    }
}
