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
   * Cake Model beforeFind event.
   *
   * @since  COmanage Match v1.2.0
   * @param \Cake\Event\EventInterface $event  The beforeFind event that was fired.
   * @param \Cake\ORM\Query $query             Query
   * @param \ArrayObject $options              The options for the query
   * @return void
   */
  
  public function beforeFind(\Cake\Event\EventInterface $event, \Cake\ORM\Query $query, \ArrayObject $options) {
    $order = $query->clause('order');
    if ($order === null || !count($order)) {
      // Set a default order if order is not defined.
      $query->order(['name' => 'ASC']);
    }
  }
  
  /**
   * Perform Cake Model initialization.
   *
   * @since  COmanage Match v1.0.0
   * @param  array  $config Configuration options passed to constructor
   */
  
  public function initialize(array $config): void {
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
    $this->setAllowUnkeyedPrimaryLink(['install']);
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
   * Install a pre-configured set of Attributes.
   * 
   * @param  int    $matchgridId    Matchgrid ID
   * @throws \RuntimeException
   */
  
  public function install(int $matchgridId) {
    // First create an "official" attribute group, if one doesn't already exist

    $groupObj = $this->AttributeGroups->find('all', [
      'conditions' => [
        'matchgrid_id'  => $matchgridId,
        'name'          => 'official'
      ]])
      ->first();
    
    if(empty($groupObj)) {
      // No existing Attribute Group, create one

      $group = [
        'matchgrid_id'  => $matchgridId,
        'name'          => 'official'
      ];

      $groupObj = $this->AttributeGroups->newEntity($group);

      if(!$this->AttributeGroups->save($groupObj)) {
        throw new \RuntimeException(__('match.er.save', ["AttributeGroups"]));
      }
    }

    // Now add (any missing) default attributes. Populating "false" instead of "0"
    // causes Cake/PHP to not provide those values to validation, which subsequently fails.

    $attrs = [
      [
        'matchgrid_id'        => $matchgridId,
        'attribute_group_id'  => $groupObj->id,
        'name'                => 'firstname',
        'api_name'            => 'names:given',
        'alphanumeric'        => 0,
        'case_sensitive'      => 0,
        'invalidates'         => 0,
        'null_equivalents'    => 0,
        'search_distance'     => 2,
        'search_exact'        => 1,
        'search_substr_from'  => null,
        'search_substr_for'   => null,
        'attribute_map_id'    => null,
        'index_display'       => 1
      ],
      [
        'matchgrid_id'        => $matchgridId,
        'attribute_group_id'  => $groupObj->id,
        'name'                => 'lastname',
        'api_name'            => 'names:family',
        'alphanumeric'        => 0,
        'case_sensitive'      => 0,
        'invalidates'         => 0,
        'null_equivalents'    => 0,
        'search_distance'     => 2,
        'search_exact'        => 1,
        'search_substr_from'  => null,
        'search_substr_for'   => null,
        'attribute_map_id'    => null,
        'index_display'       => 1
      ],
      [
        'matchgrid_id'        => $matchgridId,
        'attribute_group_id'  => null,
        'name'                => 'dob',
        'api_name'            => 'dateOfBirth',
        'alphanumeric'        => 1,
        'case_sensitive'      => 0,
        'invalidates'         => 0,
        'null_equivalents'    => 1,
        'search_distance'     => 2,
        'search_exact'        => 1,
        'search_substr_from'  => null,
        'search_substr_for'   => null,
        'attribute_map_id'    => null,
        'index_display'       => 0
      ],
      [
        'matchgrid_id'        => $matchgridId,
        'attribute_group_id'  => null,
        'name'                => 'nationalid',
        'api_name'            => 'identifiers:identifier/national',
        'alphanumeric'        => 1,
        'case_sensitive'      => 0,
        'invalidates'         => 0,
        'null_equivalents'    => 0,
        'search_distance'     => 2,
        'search_exact'        => 1,
        'search_substr_from'  => null,
        'search_substr_for'   => null,
        'attribute_map_id'    => null,
        'index_display'       => 0
      ]
    ];

    foreach($attrs as $attr) {
      $attrObj = $this->find('all', [
        'conditions' => [
          'matchgrid_id'  => $matchgridId,
          'name'          => $attr['name']
        ]])
        ->first();
      
      if(empty($attrObj)) {
        // No existing Attribute, create one

        $attrObj = $this->newEntity($attr);

        if(!$this->save($attrObj)) {
          throw new \RuntimeException(__('match.er.save', ["Attributes"]));
        }
      }
    }
  }

  /**
   * Set validation rules.
   * 
   * @param  Validator $validator Validator
   * @return \Cake\Validation\Validator Validator
   */
  
  public function validationDefault(Validator $validator): Validator {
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
    $validator->notBlank('matchgrid_id');
    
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
    $validator->notBlank('index_display');
    
    $validator->add(
      'attribute_group_id',
      'content',
      [ 'rule' => 'isInteger' ]
    );
    $validator->allowEmptyString('attribute_group_id');
    
    $validator->add(
      'alphanumeric',
      'toggle',
      [ 'rule' => [ 'boolean' ] ]
    );
    $validator->notBlank('alphanumeric');

    $validator->add(
      'case_sensitive',
      'toggle',
      [ 'rule' => [ 'boolean' ] ]
    );
    $validator->notBlank('case_sensitive');

    $validator->add(
      'invalidates',
      'toggle',
      [ 'rule' => [ 'boolean' ] ]
    );
    $validator->notBlank('invalidates');

    $validator->add(
      'null_equivalents',
      'toggle',
      [ 'rule' => [ 'boolean' ] ]
    );
    $validator->notBlank('null_equivalents');
    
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
    $validator->notBlank('search_exact');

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
    $validator->allowEmptyString('attribute_map_id');
    
    return $validator; 
  }
}