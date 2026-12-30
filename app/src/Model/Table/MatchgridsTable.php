<?php
/**
 * COmanage Match Matchgrids Table
 *
 * Portions licensed to the University Corporation for Advanced Internet
 * Development, Inc. ("UCAID") under one or more contributor license agreements.
 * See the NOTICE file distributed with this work for additional information
 * regarding copyright ownership.
 *
 * UCAID licenses this file to you under the Apache License, Version 2.0
 * (the "License"); you may not use this file except in compliance with the
 * License. You may obtain a copy of the License at:
 *
 * http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 *
 * @link          http://www.internet2.edu/comanage COmanage Project
 * @package       match
 * @since         COmanage Match v1.0.0
 * @license       Apache License, Version 2.0 (http://www.apache.org/licenses/LICENSE-2.0)
 */

declare(strict_types = 1);

namespace App\Model\Table;

use \Cake\Datasource\EntityInterface;
use \Cake\Event\EventInterface;
use \Cake\ORM\Query;
use \Cake\ORM\RulesChecker;
use \Cake\ORM\Table;
use \Cake\Validation\Validator;

use \App\Lib\Enum\ConfidenceModeEnum;
use \App\Lib\Enum\StatusEnum;
use \App\Lib\Match\MatchgridBuilder;

class MatchgridsTable extends Table {
  use \App\Lib\Traits\AutoViewVarsTrait;
  use \App\Lib\Traits\MatchgridLinkTrait;
  use \App\Lib\Traits\PrimaryLinkTrait;
  use \App\Lib\Traits\ValidationTrait;
  
  /**
   * Perform Cake Model initialization.
   *
   * @since  COmanage Match v1.0.0
   * @param  array  $config Configuration options passed to constructor
   */
  
  public function initialize(array $config): void {
    // Timestamp behavior handles created/modified updates
    $this->addBehavior('Timestamp');
    
    // Define associations
    // Note that ->setDependent() is only really reliable to 1 level of association.
    // since it uses deleteAll(). ->setCascadeCallbacks() loads associated data
    // and can therefore reach lower levels of association. This is pretty poorly
    // documented and explained.
    $this->hasOne('MatchgridSettings')
         ->setDependent(true);
    $this->hasMany('ApiUsers')
         ->setDependent(true);
    $this->hasMany('Attributes')
         ->setDependent(true)
         ->setCascadeCallbacks(true);
    $this->hasMany('AttributeGroups')
         ->setDependent(true);
    $this->hasMany('Endpoints')
         ->setDependent(true);
    $this->hasMany('MatchgridHistoryRecords')
         ->setDependent(true);
    $this->hasMany('Permissions')
         ->setDependent(true);
    $this->hasMany('Rules')
         ->setDependent(true)
         ->setCascadeCallbacks(true);
    $this->hasMany('SystemsOfRecord')
         ->setDependent(true);
    // "Convenience" associations to separate different rule confidence modes
    $this->hasMany('CanonicalRules', ['className' => 'Rules'])
         ->setConditions(['confidence_mode' => ConfidenceModeEnum::Canonical]);
    $this->hasMany('PotentialRules', ['className' => 'Rules'])
         ->setConditions(['confidence_mode' => ConfidenceModeEnum::Potential]);
    
    $this->setDisplayField('table_name');
    
    $this->setAutoViewVars([
      'statuses' => [
        'type' => 'enum',
        'class' => 'StatusEnum'
      ]
    ]);
    
    $this->setAllowLookupPrimaryLink(['build', 'manage', 'configure', 'pending', 'reconcile']);

    $this->setRequiresMatchgrid(true);
    $this->setAllowEmptyMatchgrid(allowEmpty: true, action: 'add');
    $this->setAllowEmptyMatchgrid(allowEmpty: true, action: 'index');
    $this->setAllowEmptyMatchgrid(allowEmpty: true, action: 'select');
  }

  /**
   * Actions to perform before validation.
   * 
   * @since  @COmanage Match v1.1.0
   * @param  EventInterface $event    Event
   * @param  ArrayObject    $data     Data
   * @param  ArrayObject    $options  Options
   */

  public function beforeMarshal(EventInterface $event, \ArrayObject $data, \ArrayObject $options) {
    // We convert the table name to lowercase to avoid problems with database
    // queries due to capital letters (see CO-2477)

    if(isset($data['table_name'])) {
      $data['table_name'] = mb_strtolower($data['table_name']);
    }
  }
  
  /**
   * Build the specified Matchgrid.
   *
   * @since  COmanage Match v1.0.0
   * @param  int $id Matchgrid ID
   * @return bool    True on success
   */
  
  public function build(int $id) {
    $matchgrid = $this->getMatchgridConfig($id);
    
    $Builder = new MatchgridBuilder();
    
    $Builder->build($matchgrid, $matchgrid->attributes);
    
    return true;
  }
  
  /**
   * Define business rules.
   *
   * @since  COmanage Match v1.1.0
   * @param  RulesChecker $rules RulesChecker object
   * @return RulesChecker
   */

  public function buildRules(RulesChecker $rules): RulesChecker {
    // Two Matchgrids cannot have the same name. Since the name is used
    // to generate the matchgrid table name, and tablenames are usually
    // treated as case insensitive, we perform a case insensitive check
    // (and so can't use isUnique()).

    $rules->add([$this, 'ruleIsUnique'],
                'isUnique',
                ['errorField' => 'table_name']);
    
    // A Matchgrid cannot be deleted if it is in Active status.
    // Similar to COs in Registry PE, this requires two steps to delete a CO
    // reducing the likelihood of accidentally deleting a CO.
    // Note this rule is also called manually in MatchgridsController::delete.
    $rules->addDelete([$this, 'ruleIsActive'],
                      'isActive',
                      ['errorField' => 'status']);

    // The Matchgrid table name cannot be changed once created. For a discussion of
    // the complexities of renaming a Matchgrid, see CO-2441.
    $rules->addUpdate([$this, 'ruleMatchgridRenamed'],
                      'matchgridRenamed',
                      ['errorField' => 'table_name']);

    return $rules;
  }

  /**
   * Calculate the Matchgrid ID associated with the requested object ID.
   *
   * @since  COmanage Match v1.0.0
   * @param  Integer $id Matchgrid ID
   * @return Integer Matchgrid ID
   * @throws Cake\Datasource\Exception\RecordNotFoundException
   */
  
  public function calculateMatchgridId(int $id) {
    // In this case, $id is a matchgrid ID, so just return it. (Other models
    // will use MatchgridLinkTrait, which this class overrides.)
    
    // Verify that $id is valid. (Note MatchgridLinkTrait does a similar test.)
    $mg = $this->findById($id)->firstOrFail();
    
    return $mg->id;
  }
  
  /**
   * Modify Query for active Matchgrids.
   *
   * @since  COmanage Match v1.0.0
   * @param  Query  $query   Cake Query object
   * @param  array  $options Cake Query options
   * @return [type]          [description]
   */
  
  public function findActiveMatchgrids(Query $query, array $options) {
    return $query->where(['status' => StatusEnum::Active])->select(['id', 'table_name', 'description']);
  }
  
  /**
   * Get the configuration for the specified Matchgrid.
   *
   * @since  COmanage Match v1.0.0
   * @param  int                             $id Matchgrid ID
   * @return Cake\Datasource\EntityInterface     Matchgrid object
   * @throws Cake\Datasource\Exception\InvalidPrimaryKeyException
   */
  
  public function getMatchgridConfig($id) {
    return $this->get($id, 
                      contain: [
                        'Attributes' => [
                          'AttributeGroups',
                          'sort' => [
                            'Attributes.ordr' => 'ASC', 
                            'Attributes.name' => 'ASC'
                          ]
                        ],
                        'MatchgridSettings'
                      ]);
  }
  
  /**
   * Remove the Matchgrid table.
   *
   * @since  COmanage Match v1.1.0
   * @param  EntityInterface $Matchgrid Matchgrid entity
   * @return bool                       True on success
   */
  
  public function removeTable(EntityInterface $Matchgrid) {
    $Builder = new MatchgridBuilder();
    
    return $Builder->removeTable($Matchgrid);
  }

  /**
   * Application Rule to determine if the current entity is not Active.
   *
   * @param   Entity  $entity   Entity to be validated
   * @param   array   $options  Application rule options
   *
   * @return bool|string true if the Rule check passes, false otherwise
   * @since  COmanage Match v1.1.0
   */

  public function ruleIsActive($entity, array $options): bool|string {
    // We want negative logic since we want to fail if the record is Active
    if($entity->status === StatusEnum::Active) {
      return __('match.er.mg.active');
    }

    return true;
  }

  /**
   * Application Rule to determine if the current entity is uniquely named
   * (case insensitive).
   *
   * @param   Entity  $entity   Entity to be validated
   * @param   array   $options  Application rule options
   *
   * @return bool|string true if the Rule check passes, false otherwise
   * @since  COmanage Match v1.1.0
   */

  public function ruleIsUnique($entity, array $options): bool|string {
    // We don't want to perform the uniqueness check on an update where
    // the table name is not changed

    if(!$entity->id || $entity->isDirty('table_name')) {
      $c = $this->find()
                ->where(['LOWER(Matchgrids.table_name)' => strtolower($entity->table_name)])
                ->count();
      
      if($c > 0) {
        return __('match.er.mg.inuse', [$entity->table_name]);
      }
    }

    return true;
  }
  
  /**
   * Application Rule to determine if the Matchgrid is being renamed.
   *
   * @param   Entity  $entity   Entity to be validated
   * @param   array   $options  Application rule options
   *
   * @return bool|string true if the Rule check passes, false otherwise
   * @since  COmanage Match v1.2.2
   */

  public function ruleMatchgridRenamed($entity, array $options): bool|string {
    if($entity->isDirty('table_name')) {
      return __('match.er.mg.rename');
    }

    return true;
  }

  /**
   * Determine if the Matchgrid table exists.
   *
   * @since  COmanage Match v1.1.0
   * @param  EntityInterface $Matchgrid Matchgrid entity
   * @return bool                       True if the Matchgrid table exists, false otherwise
   */
  
  public function tableExists(EntityInterface $Matchgrid) {
    $Builder = new MatchgridBuilder();
    
    return $Builder->tableExists($Matchgrid);
  }

  /**
   * Set validation rules.
   * 
   * @since  COmanage Match v1.0.0
   * @param  Validator $validator Validator
   * @return \Cake\Validation\Validator Validator
   */
  
  public function validationDefault(Validator $validator): Validator  {
    $validator->add(
      'table_name',
      'length',
      [ 'rule' => [ 'maxLength', 128 ],
        'message' => __('match.er.val.length', [128]) ]
    );
    $validator->add(
      'table_name',
      'content',
      [ 'rule'     => [ 'validateSqlIdentifier' ],
        'provider' => 'table' ]
    );
    $validator->notEmptyString('table_name');
    
    $validator->add(
      'description',
      'length',
      [ 'rule' => [ 'maxLength', 128 ],
        'message' => __('match.er.val.length', [128]) ]
    );
    $validator->allowEmptyString('description');
    
    $validator->add(
      'status',
      'content',
      [ 'rule' => [ 'inList', [ 
        StatusEnum::Active,
        StatusEnum::Suspended
      ] ] ]
    );
    $validator->notEmptyString('status');
    
    return $validator; 
  }
}