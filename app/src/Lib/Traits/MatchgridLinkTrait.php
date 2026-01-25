<?php
/**
 * COmanage Match Matchgrid Link Trait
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

namespace App\Lib\Traits;

use Cake\ORM\TableRegistry;

trait MatchgridLinkTrait {
  // Does the associated model require a matchgrid ID?
  private bool $requiresMatchgrid = false;
  
  // If we normally require a matchgrid, can we proceed without one?
  // If so, for which actions? (* = all actions)
  private array $allowEmptyMatchgrid = ['*' => false];
  
  /**
   * If the associated controller normally requires a Matchgrid ID, whether the
   * Matchgrid ID can be empty.
   * 
   * @since  COmanage Match v1.0.0
   * @param  string  $action  Action to allow an empty Matchgrid ID
   * @return boolean          true if empty Matchgrid IDs are permitted for the requested action, false otherwise
   */
  
  public function allowEmptyMatchgrid(string $action) {
    if(isset($this->allowEmptyMatchgrid[$action])) {
      return $this->allowEmptyMatchgrid[$action];
    }

    return $this->allowEmptyMatchgrid['*'];
  }

  /**
   * Calculate the Matchgrid ID associated with the requested object ID.
   *
   * @since  COmanage Match v1.0.0
   * @param  int $id Object ID
   * @return int     Matchgrid ID
   * @throws Cake\Datasource\Exception\RecordNotFoundException
   */
  
  public function calculateMatchgridId(int $id) {
    // First see if the object has a direct link to Matchgrid.
    // Even if it doesn't, we'll still need the object's primary link.
    // For now we assume we have a direct foreign key to Matchgrids.
    
    $obj = $this->findById($id)->firstOrFail();
    
    if(!empty($obj->matchgrid_id)) {
      return $obj->matchgrid_id;
    }
    
    // This model probably has a primary key that isn't matchgrid.
    
    if(method_exists($this, "getPrimaryLink")) {
      $linkAttr = $this->getPrimaryLink();
      
      if(!empty($obj->$linkAttr)) {
        // Look up $linkAttr to get its Matchgrid. We currently assume only
        // one level of nesting.
        
        $linkTable = TableRegistry::getTableLocator()->get($this->getPrimaryLinkTableName());
        
        return $linkTable->calculateMatchgridId($obj->$linkAttr);
      }
    }
    
    if($this->requiresMatchgrid && !$this->allowEmptyMatchgrid) {
      throw new \LogicException("MatchgridLinkTrait::calculateMatchgridId()");
    }
    
    return null;
  }
  
  /**
   * Determine if the associated controller requires a Matchgrid ID.
   *
   * @since  COmanage Match v1.0.0
   * @return boolean True if a Matchgrid ID is required, false otherwise
   */
  
  public function requiresMatchgrid() {
    return $this->requiresMatchgrid;
  }
  
  /**
   * Set if the associated controller normally requires a Matchgrid ID, whether the
   * Matchgrid ID can be empty.
   * 
   * @since  COmanage Match v1.0.0
   * @param  boolean $allowEmpty True if the Matchgrid ID is permitted to be empty
   * @param  string  $action     Action to allow empty Matchgrids for, or null for all
   */
  
  public function setAllowEmptyMatchgrid(bool $allowEmpty, ?string $action=null) {
    if($action) {
      $this->allowEmptyMatchgrid[$action] = $allowEmpty;
    } else {
      $this->allowEmptyMatchgrid['*'] = $allowEmpty;
    }
  }
  
  /**
   * Set if the associated controller requires a Matchgrid ID.
   *
   * @since  COmanage Match v1.0.0
   * @param  boolean $required Boolean True if a Matchgrid ID is required, false otherwise
   */
  
  public function setRequiresMatchgrid(bool $required) {
    $this->requiresMatchgrid = $required;
  }
}
