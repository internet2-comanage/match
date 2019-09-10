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

use Cake\ORM\Query;
use Cake\ORM\Table;
use Cake\Validation\Validator;

use \App\Lib\Enum\ConfidenceModeEnum;
use \App\Lib\Enum\ReferenceIdEnum;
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
  
  public function initialize(array $config) {
    // Timestamp behavior handles created/modified updates
    $this->addBehavior('Timestamp');
    
    // Define associations
    // Note that ->setDependent() is only really reliable to 1 level of association.
    // since it uses deleteAll(). ->setCascadeCallbacks() loads associated data
    // and can therefore reach lower levels of association. This is pretty poorly
    // documented and explained.
    $this->hasMany('ApiUsers')
         ->setDependent(true);
    $this->hasMany('Attributes')
         ->setDependent(true)
         ->setCascadeCallbacks(true);
    $this->hasMany('AttributeGroups')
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
      'referenceidMethods' => [
        'type' => 'enum',
        'class' => 'ReferenceIdEnum'
      ],
      'statuses' => [
        'type' => 'enum',
        'class' => 'StatusEnum'
      ]
    ]);
    
    $this->setAllowLookupPrimaryLink(['manage', 'pending', 'reconcile']);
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
    
    $Builder->build("mg_" . $matchgrid->table_name, $matchgrid->attributes);
    
    return true;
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
    return $query->where(['status' => StatusEnum::Active])->select(['id', 'table_name']);
  }
  
  /**
   * Get the configuration for the specified Matchgrid.
   *
   * @since  COmanage Match v1.0.0
   * @param  int                             $id Matchgrid ID
   * @return Cake\Datasource\EntityInterface     Matchgrid object
   * @throws Cake\Datasource\Exception\InvalidPrimaryKeyException
   */
  
  protected function getMatchgridConfig($id) {
    return $this->get($id, 
                      ['contain' => [
                        'Attributes' => 'AttributeGroups'
                      ]]);
  }
  
  /**
   * Set validation rules.
   * 
   * @since  COmanage Match v1.0.0
   * @param  Validator $validator Validator
   * @return $validator           Validator
   */
  
  public function validationDefault(Validator $validator) {
    $validator->add(
      'table_name',
      'length',
      [ 'rule' => [ 'maxLength', 128 ] ]
    );
    $validator->add(
      'table_name',
      'content',
      [ 'rule'     => [ 'validateSqlIdentifier' ],
        'provider' => 'table' ]
    );
    $validator->notEmpty('table_name');
    
    $validator->add(
      'description',
      'length',
      [ 'rule' => [ 'maxLength', 128 ] ]
    );
    $validator->allowEmpty('description');
    
    $validator->add(
      'status',
      'content',
      [ 'rule' => [ 'inList', [ 
        StatusEnum::Active,
        StatusEnum::Suspended
      ] ] ]
    );
    $validator->notEmpty('status');
    
    $validator->add(
      'referenceid_method',
      'content',
      [ 'rule' => [ 'inList', [
        ReferenceIdEnum::Sequence,
        ReferenceIdEnum::UUID
      ] ] ]
    );
    $validator->notEmpty('referenceid_method');
    
    $validator->add(
      'referenceid_start',
      'content',
      [ 'rule' => [ 'range', 1, null ] ]
    );
    $validator->allowEmpty('referenceid_start');
    
    $validator->add(
      'referenceid_prefix',
      'content',
      [ 'rule' => [ 'maxLength', 32 ] ]
    );
    $validator->allowEmpty('referenceid_prefix');
    
    return $validator; 
  }
}