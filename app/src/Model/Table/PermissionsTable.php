<?php
/**
 * COmanage Match Permissions Table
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

use Cake\ORM\Rule\IsUnique;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

use \App\Lib\Enum\PermissionEnum;

class PermissionsTable extends Table {
  use \App\Lib\Traits\AutoViewVarsTrait;
  use \App\Lib\Traits\ValidationTrait;
  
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
    
    $this->setDisplayField('username');
    
    $this->setAutoViewVars([
      'matchgrids' => [
        'type' => 'select',
        'model' => 'Matchgrids',
        'find'  => 'activeMatchgrids'
      ],
      'permissions' => [
        'type' => 'enum',
        'class' => 'PermissionEnum'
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
    // We do not allow the same user to have more than one permission on the
    // same Matchgrid. (Permissions are currently inclusive of lower permissions.)
    $rules->add($rules->isUnique(
      ['username', 'matchgrid_id'],
      __('match.er.permission.exists')
    ));
    
    return $rules;
  }
  
  /**
   * Obtain the Permissions for the specified user.
   *
   * NOTE: We're using a name that matches Cakes "magic" syntax, but we're not actually following it
   *       (ie: for ->find('forUser'), but we're returning the wrong thing)
   *
   * @since  COmanage Match v1.0.0
   * @param  string $username Username to obtain Permissions for
   * @return array            Array of user Permissions
   */
  
  public function findForUser(string $username) {
    // As of Cake 4.6 (or maybe 4.5) find('list') keyField can't have null values,
    // so we manually assemble the result to an array and assign the platform a pseudo
    // identifier of -1.
    $perms = $this->find()
                  ->where(['username' => $username])
                  ->all();
    
    $ret = [];

    foreach($perms as $p) {
      $ret[ $p->matchgrid_id ?? -1 ] = $p->permission;
    }

    return $ret;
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
    $validator->notEmptyString('username');
    
    $validator->add(
      'matchgrid_id',
      'content',
      [ 'rule' => 'isInteger' ]
    );
    $validator->notEmptyString('matchgrid_id', null, function($context) {
      // matchgrid_id may be empty only if the permission is PlatformAdmin

      if(isset($context['data']['permission'])
         && $context['data']['permission'] != PermissionEnum::PlatformAdmin) {
        // This rule applies since the permission is not PlatformAdmin
        return true;
      }
      
      return false;
    });
    
    $validator->add(
      'permission',
      'content',
      [ 'rule' => [ 'inList', [ 
        PermissionEnum::MatchgridAdmin,
        PermissionEnum::PlatformAdmin,
        PermissionEnum::ReconciliationManager,
        PermissionEnum::ReconciliationSupport,
        PermissionEnum::None
      ] ] ]
    );
    $validator->notEmptyString('permission');
    
    return $validator; 
  }
}