<?php
/**
 * COmanage Match Attributes Table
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

use Cake\ORM\Table;
use Cake\Validation\Validator;

class AttributesTable extends Table {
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
    $this->addBehavior('Timestamp');
    
    // Define associations
    $this->belongsTo('AttributeGroups');
    $this->belongsTo('AttributeMaps');
    $this->belongsTo('Matchgrids');
    $this->hasMany('RuleAttributes')
         ->setDependent(true);
    $this->hasMany('CrosscheckAttributes', ['className' => 'RuleAttributes'])
     ->setForeignKey('crosscheck_attribute_id')
     ->setProperty('crosscheck_attribute');
    
    $this->setDisplayField('name');
    
    $this->setPrimaryLink('matchgrid_id');
    $this->setRequiresMatchgrid(true);
    
    $this->setAutoViewVars([
      'attributeGroups' => [
        'type' => 'select',
        'model' => 'AttributeGroups',
        'find'  => 'filterPrimaryLink'
      ],
      'attributeMaps' => [
        'type' => 'select',
        'model' => 'AttributeMaps',
        'find'  => 'filterPrimaryLink'
      ]
    ]);
  }

  /**
   * Set validation rules.
   * 
   * @param  Validator $validator Validator
   * @return $validator           Validator
   */
  
  public function validationDefault(Validator $validator) {
    $validator->add(
      'name',
      'length',
      [ 'rule' => [ 'maxLength', 128 ],
        'message' => __('match.er.val.length', [128]) ]
    );
    // name must be alphanumeric since that's what MatchgridBuilder uses to
    // construct the column name.
    $validator->add(
      'name',
      'content',
      [ 'rule'     => [ 'validateSqlIdentifier' ],
        'provider' => 'table' ]
    );
    $validator->notEmptyString('name');
    
    $validator->add(
      'matchgrid_id',
      'content',
      [ 'rule' => 'isInteger' ]
    );
    $validator->notEmptyFor('matchgrid_id', Validator::EMPTY_NULL);
    
    $validator->add(
      'description',
      'length',
      [ 'rule' => [ 'maxLength', 128 ],
        'message' => __('match.er.val.length', [128]) ]
    );
    $validator->allowEmptyString('description');
    
    $validator->add(
      'api_name',
      'length',
      [ 'rule' => [ 'maxLength', 128 ],
        'message' => __('match.er.val.length', [128]) ]
    );
    $validator->notEmptyString('api_name');
    
    $validator->add(
      'index_display',
      'toggle',
      [ 'rule' => [ 'boolean' ] ]
    );
    $validator->notEmptyFor('index_display', Validator::EMPTY_NULL);
    
    $validator->add(
      'attribute_group_id',
      'content',
      [ 'rule' => 'isInteger' ]
    );
    $validator->allowEmptyFor('attribute_group_id', Validator::EMPTY_NULL);
    
    $validator->add(
      'alphanumeric',
      'toggle',
      [ 'rule' => [ 'boolean' ] ]
    );
    $validator->notEmptyFor('alphanumeric', Validator::EMPTY_NULL);

    $validator->add(
      'case_sensitive',
      'toggle',
      [ 'rule' => [ 'boolean' ] ]
    );
    $validator->notEmptyFor('case_sensitive', Validator::EMPTY_NULL);

    $validator->add(
      'invalidates',
      'toggle',
      [ 'rule' => [ 'boolean' ] ]
    );
    $validator->notEmptyFor('invalidates', Validator::EMPTY_NULL);

    $validator->add(
      'null_equivalents',
      'toggle',
      [ 'rule' => [ 'boolean' ] ]
    );
    $validator->notEmptyFor('null_equivalents', Validator::EMPTY_NULL);
    
    $validator->add(
      'search_distance',
      'content',
      [ 'rule' => [ 'range', 1, 9 ],
        'message' => __('match.er.val.range', [1, 9]) ]
    );
    $validator->allowEmptyString('search_distance');

    $validator->add(
      'search_exact',
      'toggle',
      [ 'rule' => [ 'boolean' ] ]
    );
    $validator->notEmptyFor('search_exact', Validator::EMPTY_NULL);

    $validator->add(
      'search_substr_from',
      'content',
      [ 'rule' => [ 'range', 0, 128 ],
        'message' => __('match.er.val.range', [0, 128]) ]
    );
    $validator->allowEmptyString('search_substr_from');

    $validator->add(
      'search_substr_for',
      'content',
      [ 'rule' => [ 'range', 1, 128 ],
        'message' => __('match.er.val.range', [1, 128]) ]
    );
    $validator->allowEmptyString('search_substr_for');
    
    $validator->add(
      'attribute_map_id',
      'content',
      [ 'rule' => 'isInteger' ]
    );
    $validator->allowEmptyFor('attribute_map_id', Validator::EMPTY_NULL);
    
    return $validator; 
  }
}