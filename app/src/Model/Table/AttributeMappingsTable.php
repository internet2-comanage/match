<?php
/**
 * COmanage Match Attribute Mappings Table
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

class AttributeMappingsTable extends Table {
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
    $this->belongsTo('AttributeMaps');
    
    $this->setDisplayField('query');

    $this->setPrimaryLink('attribute_map_id');
    $this->setAllowUnkeyedPrimaryLink(['install']);
    $this->setRequiresMatchgrid(true);
  }
  
  /**
   * Install a pre-configured set of Attribute Mappings.
   * 
   * @param  int    $attributeMapId Attribute Map ID to install into
   * @param  string $mapping        Mapping to install, currently only "nicknames.en" is supported
   * @throws \InvalidArgumentException
   * @throws \RuntimeException
   */
  
  public function install(int $attributeMapId, string $mapping) {
    if($mapping != 'nicknames.en') {
      throw new \InvalidArgumentException(__('match.er.attrmap.unknown', $mapping));
    }

    // For now, we assume this is the CSV file from this project:
    // https://github.com/carltonnorthern/nickname-and-diminutive-names-lookup
    $infile = fopen(ROOT . DS . "vendor" . DS . "nicknames" . DS . "names.csv", "r");
    
    // We'll build an array of name -> nickname by cross referencing each set of
    // names. There may be some duplicates, so we use query -> value -> true
    // format.
    
    $namemap = [];   // Inbound mapping (from file)
    $curmap = [];    // Current mapping (from database)
    
    while(($row = fgetcsv($infile))) {
      foreach($row as $q) {
        foreach($row as $v) {
          if($q == $v) {
            continue;
          }
          
          $namemap[$q][$v] = true;
        }
      }
    }
    
    // Pull the current mappings so we can skip any that are already in place
    
    $curmapobjs = $this->find('all') //, ['keyField' => 'query', 'valueField' => 'value'])
                       ->where(['attribute_map_id' => $attributeMapId])
                       ->all();
    
    // Transform the result into a lookup-able dictionary of the same format
    // as $namemap, since we might have multiple values for the same key.
    
    foreach($curmapobjs as $o) {
      $curmap[ $o->query ][ $o->value ] = true;
    }
    
    foreach($namemap as $q => $vs) {
      foreach($vs as $v => $status) {
        if(!isset($curmap[$q][$v])) {
          $mapping = $this->newEmptyEntity();
          
          $mapping->attribute_map_id = $attributeMapId;
          $mapping->query = $q;
          $mapping->value = $v;

          if(!$this->save($mapping)) {
            throw new \RuntimeException(__('match.er.save', ['AttributeMappings']));
          }
        }
      }
    }
    
    fclose($infile);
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
      'query',
      'length',
      [ 'rule' => [ 'maxLength', 80 ],
        'message' => __('match.er.val.length', [80]) ]
    );
    $validator->notEmptyString('name');
    
    $validator->add(
      'value',
      'length',
      [ 'rule' => [ 'maxLength', 80 ],
        'message' => __('match.er.val.length', [80]) ]
    );
    $validator->notEmptyString('description');
    
    $validator->add(
      'attribute_map_id',
      'content',
      [ 'rule' => 'isInteger' ]
    );
    $validator->notBlank('attribute_map_id');
    
    return $validator; 
  }
}
