<?php
/**
 * COmanage Match API Users Table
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

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\ORM\TableRegistry;
use Cake\Validation\Validator;

use \App\Lib\Enum\ResolutionModeEnum;

class ApiUsersTable extends Table {
  use \App\Lib\Traits\AutoViewVarsTrait;
  use \App\Lib\Traits\MatchgridLinkTrait;
  use \App\Lib\Traits\PrimaryLinkTrait;
  
  /**
   * Perform Cake Model initialization.
   *
   * @since  COmanage Match v1.0.0
   * @param  array  $config Configuration options passed to constructor
   */
  
  public function initialize(array $config): void {
    $this->addBehavior('Timestamp');
    
    // Define associations
    $this->belongsTo('Matchgrids');
    $this->belongsTo('SystemsOfRecord')
         // Cake Inflection is not working correctly and is determing the 
         // foreign key to be named "s_id"
         ->setForeignKey('system_of_record_id')
         ->setProperty('system_of_record');
    
    $this->setDisplayField('username');
    
    $this->setPrimaryLink('matchgrid_id');
    $this->setRequiresMatchgrid(true);
    $this->setAllowEmptyMatchgrid(true);
    $this->setAllowEmptyPrimaryLink(true);
    
    $this->setAutoViewVars([
      'systemsOfRecord' => [
        'type'  => 'select',
        'model' => 'SystemsOfRecord',
        'find'  => 'filterPrimaryLink',
        'order' => ['label' => 'ASC']
      ]
    ]);
  }
  
  /**
   * Callback to construct RulesChecker.
   *
   * @since  COmanage Match v1.0.0
   * @param  RulesChecker $rules Cake RulesChecker
   * @return RulesChecker        Cake RulesChecker
   */
  
  public function buildRules(RulesChecker $rules): RulesChecker {
    $rules->add(
      [$this, 'checkUsername'],
      'checkUsername',
      ['errorField' => 'username',
       'message' => __('match.er.format')]
    );
    
    return $rules;
  }
  
  /**
   * Verify the requested username is conformant with API Username rules.
   *
   * @since  COmanage Match v1.0.0
   * @param  ApiUser         $entity  ApiUser object
   * @param  array           $options Options as passed via buildRules
   * @return boolean         True if the rule check passes, false if not
   * @throws Cake\Datasource\Exception\RecordNotFoundException
   */
  
  public function checkUsername(\App\Model\Entity\ApiUser $entity, array $options) {
    // We currently require API usernames to be formatted as
    //  (1) No dots for Platform API users (eg: "admin")
    //  (2) Prefixed with matchgrid name+dot for Matchgrid API users (eg: "matchgrid.sis")
    // This is to simplify runtime authentication, even with matchgrid_id being
    // associated with the record in the api_users table. Largely the concern is
    // that otherwise if the same username is registered as both a Platform and
    // Matchgrid API user, it isn't possible to know which one the client is trying
    // to authenticate as in a Matchgrid context. (In a Platform context we can
    // simply ignore the Matchgrid API user, but a Platform API user has access
    // to the Matchgrid APIs.)
    
    if($entity->isDirty('username')) {
      // Username has been changed, so verify new syntax
      
      if($entity->matchgrid_id) {
        // This is a Matchgrid API user, so make sure it is prefixed with the matchgrid name
        
        $matchgrids = TableRegistry::getTableLocator()->get('Matchgrids');
        // This throws Cake\Datasource\Exception\RecordNotFoundException if not found
        $matchgrid = $matchgrids->get($entity->matchgrid_id);
        
        $prefix = $matchgrid->table_name . ".";
        
        if(strncmp($entity->username, $prefix, strlen($prefix))) {
          return false;
        }
      } else {
        // This is a Platform API user, so make sure it does not have a .
        
        if(strstr($entity->username, '.')) {
          return false;
        }
      }
    }
    
    // Checks complete
    return true;
  }
  
  /**
   * Custom finder to obtain SoR and Matchgrid info with user data.
   *
   * @since  COmanage Match v1.0.0
   * @param  Query $query   Cake Query object
   * @param  array $options Query options
   * @return Query          Cake Query object
   */
  
  public function findAuthorization(\Cake\ORM\Query $query, array $options) {
    // Modify the find to only be within the requested matchgrid.
    
    return $query->contain(['Matchgrids', 'SystemsOfRecord']);
  }
  
  /**
   * Set validation rules.
   * 
   * @since  COmanage Match v1.0.0
   * @param  Validator $validator Validator
   * @return \Cake\Validation\Validator Validator
   */
  
  public function validationDefault(Validator $validator): Validator {
    $validator->add(
      'username',
      'length',
      [ 'rule' => [ 'maxLength', 128 ],
        'message' => __('match.er.val.length', [128]) ]
    );
    // notEmpty is old style, use notBlank
    $validator->notEmptyString('username');
    
    $validator->add(
      'password',
      'length',
      [ 'rule' => [ 'maxLength', 80 ],
        'message' => __('match.er.val.length', [80]) ]
    );
    $validator->notEmptyString('password');
    
    $validator->add(
      'matchgrid_id',
      'content',
      [ 'rule' => 'isInteger' ]
    );
    $validator->allowEmptyString('matchgrid_id');
    
    $validator->add(
      'system_of_record_id',
      'content',
      [ 'rule' => 'isInteger' ]
    );
    $validator->allowEmptyString('system_of_record_id');
    
    return $validator; 
  }
}