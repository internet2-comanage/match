<?php
/**
 * COmanage Match API Users Controller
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

use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Event\EventInterface;
use Cake\Routing\Router;

class ApiUsersController extends StandardController {
  public array $pagination = [
    'order' => [
      'ApiUsers.username' => 'asc'
    ]
  ];
  
  /**
   * Callback run prior to the view rendering.
   *
   * @since  COmanage Match v1.0.0
   * @param \Cake\Event\EventInterface $event Cake Event
   */

  public function beforeRender(EventInterface $event) {
    parent::beforeRender($event);
    
    // Populate a pointer to the REST API for configuration purposes
    $mgid = isset($this->cur_mg->id) ? $this->cur_mg->id : null;
    
    $fragment = "/api/" . ($mgid ? $mgid : "{matchgrid_id}") . "/v1";
    
    $this->set('vv_api_uri', Router::url($fragment, true));
  }

  /**
   * Generate a redirect for a Standard Object operation.
   *
   * @since  COmanage Match v1.3.0
   * @return \Cake\Http\Response
   */
  
  public function generateRedirect() {
    try {
      return parent::generateRedirect();
    }
    catch(RecordNotFoundException $e) {
      // ApiUsers is a bit unusual in that it works at both the Matchgrid and Platform
      // level, meaning there may or may not be a primary link. When a Platform level
      // ApiUser is deleted, getPrimaryLink will attempt to find the primary link for
      // the deleted record, but fail because the record has been deleted (and Match does
      // not use ChangelogBehavior). This doesn't happen for other models because the
      // Primary Link is cached before delete from a prior lookup, but in this case
      // the value is null so it's not considered a valid cache value.

      // As a workaround we simply catch the exception and issue our own redirect.

      return $this->redirect(['action' => 'index']);
    }

    // We shouldn't get any other exceptions, so we'll let any others bubble up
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
    
    if(!$platformAdmin && !$mgid) {
      // Normally this is done in AppController::setMatchgrid, but since we
      // allow empty Matchgrid ID we have to manually check here.
      throw new \RuntimeException(__('match.er.mgid'));
    }
    
    $p = [
      'add'       => $platformAdmin || $mgAdmin,
      'delete'    => $platformAdmin || $mgAdmin,
      'edit'      => $platformAdmin || $mgAdmin,
      'index'     => $platformAdmin || $mgAdmin,
      'view'      => false
    ];
    
    $this->set('vv_permissions', $p);
    return $p[$this->request->getParam('action')];
  }
}