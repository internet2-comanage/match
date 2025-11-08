<?php
/**
 * COmanage Match Auth Component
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

/**
 * While Match 1.2.x and earlier used Cake's native Authentication infrastructure,
 * this was refactored (again) in Cake 5. Since we already have our own authorization
 * logic, and Registry PE relies entirely on its own Authentication infrastructure
 * (RegistryAuthComponent), as of Match 1.3.0 we'll follow the Registry PE model.
 * 
 * The concept here is that MatchAuthComponent takes control of the request
 * until authnz is complete. So if MatchAuthComponent determines that the
 * request is not from a valid user, it is the component's responsibility to
 * generate the appropriate response (401 for REST, redirect to login for UI).
 *
 * After the initial authnz is completed, Controllers may make calls into the
 * Component to get specific information (eg: the authenticated username).
 */

declare(strict_types = 1);

namespace App\Controller\Component;

use Cake\Controller\Component;
use Cake\Core\Configure;
use Cake\Datasource\FactoryLocator;
use Cake\Event\EventInterface;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Exception\UnauthorizedException;
use Cake\Log\Log;
use Cake\ORM\TableRegistry;
use \App\Lib\Enum\PermissionEnum;

class MatchAuthComponent extends Component {
  // Cached copy of permissions, by username
  protected $userPermissions = null;

  // The successfully authenticated user
  protected ?string $authenticatedUser = null;

  // Was this an API user?
  protected bool $authenticatedApiUser = false;

  // For API Users, which Matchgrid?
  // Note the default "null" is also equivalent to "platform API user"
  protected ?int $authApiMatchgridId = null;

  /**
   * Class initializations.
   *
   * @since  COmanage Match v1.0.0
   */
  
  public function initialize(array $config): void {
    parent::initialize($config);
  }

  /**
   * Authenticate an API User.
   *
   * @since  COmanage Registry v5.0.0
   * @return bool True if authentication was successful, false otherwise.
   * @throws InvalidArgumentException
   */

  protected function authenticateApiUser(): bool {
    if(empty($_SERVER['PHP_AUTH_USER']) || empty($_SERVER['PHP_AUTH_PW'])) {
      Log::write('error', "Empty value(s) received for PHP_AUTH_USER and/or PHP_AUTH_PW");
      throw new \InvalidArgumentException(__('match.er.auth.api.invalid'));
    }

    $ApiUsers = TableRegistry::getTableLocator()->get('ApiUsers');

    try {
      // validateKey takes care of all validity logic, as well as rehashing (if needed)
      // $this->cache['api_user']['co_id'] = $ApiUsers->validateKey($_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW'], $_SERVER['REMOTE_ADDR']);

      $this->authApiMatchgridId = $ApiUsers->validateKey($_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW'], $_SERVER['REMOTE_ADDR']);

      $this->authenticatedUser = $_SERVER['PHP_AUTH_USER'];
      $this->authenticatedApiUser = true;
      Log::write('debug', "Authenticated API User \"" . $this->authenticatedUser . "\"");

      return true;
    }
    catch(\Exception $e) {
      Log::write('debug', "User authentication failed: " . $e->getMessage());
      throw new \InvalidArgumentException($e->getMessage());
    }

    // Note we shouldn't actually get here, but as a failsafe...
    return false;
  }

  /**
   * Callback run prior to the request action.
   *
   * @since  COmanage Registry v5.0.0
   * @param  EventInterface $event Cake Event
   */

  public function beforeFilter(EventInterface $event) {
    $controller = $event->getSubject();
    $request = $controller->getRequest();
    $session = $request->getSession();

    $id = null;
    $passed = $request->getParam('pass');

    if(!empty($passed[0])) {
      $id = (int)$passed[0];
    }

    // Make sure we have a Matchgrid context before isAuthorized() is called
    $controller->setMatchgrid();

    // We follow the same rough pattern as RegistryAuthComponent,
    // but because Match has pre-existing isAuthorized calls on each controller
    // (originally used with Cake's authorization infrastructure) we'll just
    // leverage that here to avoid rewriting all those calls.

    // Do we have an authenticated user session?

    // Note we don't stuff anything into the session, the only attribute
    // is the username, which is actually loaded by login.php.

    $auth = $session->read('Auth');

    if(empty($auth) && $this->getConfig('apiUser')) {
      // There are no unauthenticated API calls, so always require a valid user

      $ApiUsers = TableRegistry::getTableLocator()->get('ApiUsers');

      try {
        if($this->authenticateApiUser()) {
          // Authz is handled by the controller, which for an API request is
          // TapApiController::isAuthorized.

          // Pull userinfo in a format compatible with the old authnz infrastructure
          $userInfo = $ApiUsers->find()
                               ->where(['username' => $this->authenticatedUser])
                               ->contain(['SystemsOfRecord'])
                               ->firstOrFail()
                               ->toArray();

          if($controller->isAuthorized($userInfo)) {
            $event->setResult(true);
            return;
          }
        }

        // Permission denied
        throw new ForbiddenException(__('match.er.auth'));
      }
      catch(RecordNotFoundException $e) {
        // Requested record does not exist. For platform API users, we can return
        // a RecordNotFoundException, otherwise we recast to generate permission denied.
        Log::write('debug', "User authorization failed: " . $e->getMessage());

        if($ApiUsers->getUserPrivilege($this->authenticatedUser) === true) {
          throw $e;
        } else {
          throw new UnauthorizedException(__('match.er.auth.api.failed'));
        }
      }
      catch(\Exception $e) {
        Log::write('debug', $e->getMessage());
        // Obfuscate the error message, which is available in the logs
        throw new UnauthorizedException(__('match.er.auth.api.failed'));
      }
    }

    if(!empty($auth['external']['user'])) {
      // We have a valid username that is *authenticated* for the current request.
      // For historical reasons we put the username in an array to pass it around,
      // though at least for now we don't have anything else to pass with it.

      $this->authenticatedUser = $auth['external']['user'];
      
      $userInfo = ['username' => $this->authenticatedUser];

      // Pass the userinfo to the view
      $controller->set('vv_user', $userInfo);

      if($controller->isAuthorized($userInfo)) {
        // Authorization successful
        $event->setResult(true);
        return;
      }
      
      if(Configure::read('debug')) {
        // For testing purposes, throw an error, but in production we want to
        // redirect to /login
        if($request->is('ajax') || $request->is('restful')) {
          // Permission denied
          throw new ForbiddenException(__('match.er.auth'));
        }
        $controller->Flash->error("Authorization Failed (MatchAuthComponent)");
        $event->setResult($controller->redirect("/"));
        return;
      }

      $controller->Flash->error(__('match.er.auth'));
    }

    if($request->is('ajax') || $request->is('restful')) {
      // Permission denied
      throw new ForbiddenException(__('match.er.auth'));
    }
    
    // No authentication, redirect to login
    
    // We want to come back to where we started
    $session->write('Auth.target', $request->getRequestTarget());
    
    $event->setResult($controller->redirect("/auth/login/login.php"));
  }

  /**
   * Obtain the identifier of the currently authenticated user.
   *
   * @since  COmanage Match v1.3.0
   * @return string The authenticated user identifier or null if no authenticated user
   */

  public function getAuthenticatedUser(): ?string {
    return $this->authenticatedUser;
  }

  /**
   * Calculate Match permissions for the specified user.
   *
   * @since  COmanage Match v1.0.0
   * @param  String  $username    Username of subject to obtain permissions for
   * @return Array of authorizations, as documented above
   */
  
  protected function getPermissions($username) {
    if(!empty($this->userPermissions[$username])) {
      return $this->userPermissions[$username];
    }
    
    $this->userPermissions[$username] = [
      // Platform Admin
      'cmadmin' => false,
      // Matchgrid Permissions, keyed on Matchgrid ID
      'matchgrids' => []
    ];
    
    // Pull the permissions from the database
    $Permissions = TableRegistry::getTableLocator()->get('Permissions');
    $perms = $Permissions->findForUser($username);
    
    foreach($perms as $mgid => $p) {
      if($p == PermissionEnum::None) {
        // Skip None permissions.
        continue;
      }
      
      if($p == PermissionEnum::PlatformAdmin) {
        $this->userPermissions[$username]['cmadmin'] = true;
      } elseif($mgid) {
        // Currently Permissions are hierarchical (ie: MatchgridAdmin implies
        // ReconciliationManager), but this could change in the future, so we
        // track everything separately.
        $this->userPermissions[$username]['matchgrids'][$mgid][$p] = true;
      }
    }
    
    return $this->userPermissions[$username];
  }
  
  /**
   * Obtain the Matchgrid Permission for the specified user.
   *
   * @since  COmanage Match v1.0.0
   * @param  String  $username    Username
   * @param  Integer $matchgridId Matchgrid ID
   * @return PermissionEnum       Permission 
   */
  
  public function getGridPermissions($username, $matchgridId) {
    $perms = $this->getPermissions($username);
    
    if(!isset($perms['matchgrids'][$matchgridId])) {
      return [];
    }
    
    return $perms['matchgrids'][$matchgridId];
  }
  
  /**
   * Determine if the specified user is a match administrator for the specified matchgrid.
   *
   * @since  COmanage Match v1.0.0
   * @param  String  $username    Username
   * @param  Integer $matchgridId Matchgrid ID
   * @return boolean              true if $username is a match administrator for $matchgridId
   */
  
  public function isMatchAdmin($username, $matchgridId) {
    $perms = $this->getPermissions($username);
    
    if($matchgridId
       && isset($perms['matchgrids'][$matchgridId][PermissionEnum::MatchgridAdmin])
       && $perms['matchgrids'][$matchgridId][PermissionEnum::MatchgridAdmin]) {
      return true;
    }
    
    return false;
  }
  
  /**
   * Determine if the specified user is a platform administrator.
   *
   * @since  COmanage Match v1.0.0
   * @param  String  $username Username
   * @return boolean           true if $username is a platform administrator
   */
  
  public function isPlatformAdmin($username) {
    $perms = $this->getPermissions($username);
    
    return $perms['cmadmin'];
  }
  
  /**
   * Determine if the specified user is a reconciliation manager for the specified matchgrid.
   *
   * @since  COmanage Match v1.0.0
   * @param  String  $username    Username
   * @param  Integer $matchgridId Matchgrid ID
   * @return boolean              true if $username is a reconciliation manager for $matchgridId
   */
  
  public function isReconciliationManager($username, $matchgridId) {
    $perms = $this->getPermissions($username);
    
    if($matchgridId
       && isset($perms['matchgrids'][$matchgridId][PermissionEnum::ReconciliationManager])
       && $perms['matchgrids'][$matchgridId][PermissionEnum::ReconciliationManager]) {
      return true;
    }
    
    return false;
  }
  
  /**
   * Obtain permissions for rendering menu options
   *
   * @since  COmanage Match v1.0.0
   * @param  String  $username    Username of subject to obtain permissions for
   * @param  Integer $matchgridId Matchgrid ID to obtain permissions for, if known
   * @return Array of authorizations, keyed on menu item
   */
  
  public function menuPermissions($username, $matchgridId=null) {
    $perms = $this->getPermissions($username);
    
    $platformAdmin = $this->isPlatformAdmin($username);
    $mgAdmin = $this->isMatchAdmin($username, $matchgridId);
    $recMgr = $this->isReconciliationManager($username, $matchgridId);
    
    return [
      // Manage configuration of the current matchgrid
      'api_users'          => $platformAdmin || $mgAdmin,
      'attribute_groups'   => $platformAdmin || $mgAdmin,
      'attribute_maps'     => $platformAdmin || $mgAdmin,
      'attributes'         => $platformAdmin || $mgAdmin,
      'display'            => $platformAdmin || $mgAdmin, // || $recMgr, this isn't yet implemented in the controller
      'endpoints'          => $platformAdmin || $mgAdmin,
      'matchgrid_settings' => $platformAdmin || $mgAdmin,
      'rules'              => $platformAdmin || $mgAdmin,
      'systems_of_record'  => $platformAdmin || $mgAdmin,
      'reconcile'          => $platformAdmin || $mgAdmin || $recMgr,
      // Permissions specific to a matchgrid
      'gridroles'          => $perms['matchgrids'],
      // Overall permission to manage the matchgrids
      'matchgrids'         => $platformAdmin,
      // Overall permission to manage permissions
      'permissions'        => $platformAdmin
    ];
  }
}
