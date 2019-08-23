<?php
/**
 * COmanage Match PrimaryLink Trait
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

trait PrimaryLinkTrait {
  // Primary Link field (eg: model:matchgrid_id)
  private $primaryLink = null;
  
  // Allow empty primary link?
  private $allowEmpty = false;
  
  /**
   * Whether the primary link is permitted to be empty.
   * 
   * @since  COmanage Match v1.0.0
   * @param boolean $allowEmpty true if the primary link is permitted to be empty
   */
  
  public function allowEmptyPrimaryLink() {
    return $this->allowEmpty;
  }
  
  /**
   * Calculate the Primary Link ID associated with the requested object ID.
   *
   * @since  COmanage Match v1.0.0
   * @param  int $id Object ID
   * @return int     Primary Link ID
   * @throws Cake\Datasource\Exception\RecordNotFoundException
   */
  
  public function calculatePrimaryLinkId(int $id) {
    $obj = $this->findById($id)->firstOrFail();
    //select([$this->primaryLink]);
    
    return $obj->${$this->primaryLink};
  }
  
  /**
   * Generate an ORM Query for the Primary Link.
   *
   * @since  COmanage Match v1.0.0
   * @param  CakeORMQuery $query   Cake ORM Query
   * @param  array        $options Cake ORM Query options
   * @return CakeORMQuery          Cake ORM Query
   */
  
  public function findFilterPrimaryLink(\Cake\ORM\Query $query, array $options) {
    return $query->where([$this->getPrimaryLink() => $options[$this->primaryLink]]);
  }
  
  /**
   * Obtain the primary link.
   *
   * @since  COmanage Match v1.0.0
   * @return string Primary link attribute
   */
  
  public function getPrimaryLink() {
    return $this->primaryLink;
  }
  
  /**
   * Set whether the primary link is permitted to be empty.
   * 
   * @since  COmanage Match v1.0.0
   * @param boolean $allowEmpty true if the primary link is permitted to be empty
   */
  
  public function setAllowEmptyPrimaryLink(bool $allowEmpty) {
    $this->allowEmpty = $allowEmpty;
  }
  
  /**
   * Set the primary link attribute.
   *
   * @since  COmanage Match v1.0.0
   * @param  string $field Primary link attribute
   */ 
  
  public function setPrimaryLink($field) {
    $this->primaryLink = $field;
  }
}
