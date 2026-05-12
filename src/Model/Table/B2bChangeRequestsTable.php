<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * B2bChangeRequests - queue of operator-submitted edits awaiting admin
 * approval. Schema: see migration CreateB2bChangeRequests.
 */
class B2bChangeRequestsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('b2b_change_requests');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');

        // submitter
        $this->belongsTo('Users', ['foreignKey' => 'user_id']);
        // which cinema the change targets
        $this->belongsTo('CinemaSources', ['foreignKey' => 'cinema_source_id']);
        // who reviewed it (admin) - optional, FK to users
        $this->belongsTo('Reviewers', [
            'className'  => 'Users',
            'foreignKey' => 'reviewed_by',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('user_id')->requirePresence('user_id', 'create')->notEmptyString('user_id')
            ->integer('cinema_source_id')->requirePresence('cinema_source_id', 'create')
            ->scalar('entity_type')->inList('entity_type', ['cinemas', 'sessions'])
            ->scalar('payload')->notEmptyString('payload')
            ->scalar('status')->inList('status', ['pending', 'approved', 'rejected']);
        return $validator;
    }
}
