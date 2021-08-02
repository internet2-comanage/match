<?php
/**
 * COmanage Match Attribute Mappings Controller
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

class AttributeMappingsController extends StandardController {
  public $pagination = [
    'order' => [
      'AttributeMappings.query' => 'asc',
      'AttributeMappings.value' => 'asc'
    ]
  ];
  
  /**
   * Handle an edit action for a Standard object.
   *
   * @since  COmanage Match v1.0.0
   */
  
  public function install() {
    try {
      $this->AttributeMappings->install((int)$this->request->getQuery('attribute_map_id'),
                                        $this->request->getQuery('mapping'));
      
      $this->Flash->success(__('match.rs.AttributeMappings.install'));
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
    $platformAdmin = $this->Authorization->isPlatformAdmin($user['username']);
    
    $mgAdmin = $this->Authorization->isMatchAdmin($user['username'], $this->cur_mg->id);
    
    $p = [
      'add'       => $platformAdmin || $mgAdmin,
      'delete'    => $platformAdmin || $mgAdmin,
      'edit'      => $platformAdmin || $mgAdmin,
      'index'     => $platformAdmin || $mgAdmin,
      'install'   => $platformAdmin || $mgAdmin,
      'view'      => false
    ];
    
    $this->set('vv_permissions', $p);
    return $p[$this->request->getParam('action')];
  }
}