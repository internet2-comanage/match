<?php
/**
 * COmanage Match Attributes Controller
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
 * @link          https://www.internet2.edu/comanage COmanage Project
 * @package       match
 * @since         COmanage Match v1.0.0
 * @license       Apache License, Version 2.0 (http://www.apache.org/licenses/LICENSE-2.0)
 */

declare(strict_types = 1);

namespace App\Controller;

class AttributesController extends StandardController {
  public array $pagination = [
    'order' => [
      'Attributes.ordr' => 'asc',
      'Attributes.name' => 'asc'
    ]
  ];
  
  /**
   * Install default Attributes.
   *
   * @since  COmanage Match v1.1.0
   */
  
  public function install() {
    try {
      $this->Attributes->install($this->cur_mg->id);
      
      $this->Flash->success(__('match.rs.Attributes.install'));
    }
    catch(Exception $e) {
      $this->Flash->error($e->getMessage());
    }
    
    return $this->generateRedirect();
  }

  /**
   * Authorization for this Controller, called by Auth component
   * - postcondition: $vv_permissions set with calculated permissions for this Controller
   *
   * @since  COmanage Match v1.0.0
   * @param  Array   $user Array of user data
   * @return Boolean True if authorized for the current action, false otherwise
   */
  
  public function isAuthorized(Array $user) {
    $mgid = isset($this->cur_mg->id) ? $this->cur_mg->id : null;
    
    $platformAdmin = $this->MatchAuth->isPlatformAdmin($user['username']);
    
    $mgAdmin = $this->MatchAuth->isMatchAdmin($user['username'], $mgid);
    
    $p = [
      'add'       => $platformAdmin || $mgAdmin,
      'delete'    => $platformAdmin || $mgAdmin,
      'duplicate' => $platformAdmin || $mgAdmin,
      'edit'      => $platformAdmin || $mgAdmin,
      'index'     => $platformAdmin || $mgAdmin,
      'install'   => $platformAdmin || $mgAdmin,
      'view'      => false
    ];
    
    $this->set('vv_permissions', $p);
    return $p[$this->request->getParam('action')];
  }
}