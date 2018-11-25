<?php
/**
 * COmanage Match TIER API Controller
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

namespace App\Controller;

use Cake\ORM\TableRegistry;
use Cake\Log\Log;

use \App\Lib\Enum\ConfidenceModeEnum;
use \App\Lib\Enum\ResolutionModeEnum;
use \App\Lib\Enum\StatusEnum;

class TierApiController extends AppController {
  // Set by dispatched functions to control results
  protected $statusCode = 500;
  protected $result = [];
  
  /**
   * Perform Cake Controller initialization.
   *
   * @since  COmanage Match v1.0.0
   */
  
  public function initialize() {
    // We should merge back in so we don't have a fully custom initialize
//      parent::initialize();
    
    $this->loadComponent('RequestHandler');
//      $this->loadComponent('Flash');
/*    
    $this->loadComponent('Auth', [
      'authorize' => 'Controller',
      'authenticate' => [ 
        'Env'
      ],
      'unauthorizedRedirect' => '/match/webroot/auth/login'
/
      'loginAction' => [
          'controller' => 'Users',
          'action' => 'login'
      ],
         // If unauthorized, return them to page they were just on
        'unauthorizedRedirect' => $this->referer()
        /
    ]);*/

    // Allow the display action so our PagesController
    // continues to work. Also enable the read only actions.
//        $this->Auth->allow(['display', 'view', 'index']);

// XXX do we want to reenable either of these in some limited mode?
    /*
     * Enable the following components for recommended CakePHP security settings.
     * see https://book.cakephp.org/3.0/en/controllers/components/security.html
     */
//      $this->loadComponent('Security');

// XXX this is deprecated, look at https://book.cakephp.org/3.0/en/controllers/middleware.html#csrf-middleware 
//      $this->loadComponent('Csrf');
  }

  /**
   * Callback run prior to the request action.
   *
   * @since  COmanage Match v1.0.0
   * @param  Event $event Cake Event
   */

  public function beforeFilter(\Cake\Event\Event $event) {
    // We need the current matchgrid (if set) before we configuration authentication
    
    $mgid = $this->request->getParam('matchgrid_id');
    
    $this->loadComponent('Auth', [
      'authorize' => 'Controller',
      'authenticate' => [
        'Basic' => [
          'fields'    => ['username' => 'username', 'password' => 'password'],
          'userModel' => 'ApiUsers',
          // Custom finder to constrain users to the request matchgrid
          // We don't currently use this since Platform API users can access
          // any matchgrid, but won't have the matchgrid ID set. (We could
          // retrieve where $mgid||null, but we still have to filter in
          // isAuthorized anyway.)
//          'finder'    => ['withinMatchgrid' => ['matchgrid' => $mgid]]
          // But we do want to pull SoR information for authz purposes
          'finder' => 'authorization'
        ]
      ],
      'storage' => 'Memory',
      'unauthorizedRedirect' => false
    ]);
    
    parent::beforeFilter($event);
  }

  /**
   * Handle an API Request Current Values request, ie: GET /v1/people/sor/sorid
   * 
   * @since  COmanage Match v1.0.0
   */
  
  public function current() {
// XXX some overlap with inventory()
    $result = null;
    $statusCode = 200;
    
    $matchgridId = (int)$this->request->getParam('matchgrid_id');
    $sor = $this->request->getParam('sor');
    $sorid = $this->request->getParam('sorid');
    
    try {
      $MatchService = new \App\Lib\Match\MatchService();
      
      $MatchService->connect();
      $MatchService->setConfig($matchgridId);
      
      $results = $MatchService->getSorAttributes($sor, $sorid);
// XXX $results->getResultsForJson(); but $result is an array, not a Result Manager
      
      if($results->count()==0) {
        $statusCode = 404;
      } else {
        $result = $results->getResultsForJson('current');
      }
      // We shouldn't get more than one row
      
      $MatchService->disconnect();
    }
    catch(\Exception $e) {
      $statusCode = 500;
      $result['error'] = $e->getMessage();
      Log::write('error', $e->getMessage());
    }
    
    $this->viewBuilder()->setLayout('rest');
    
    $this->response = $this->response->withStatus($statusCode);
    
    // Set the result data and render the default API response view
    $this->set('vv_result', $result);
    $this->render('response');
  }
  
  /**
   * Dispatch an API request.
   *
   * @since  COmanage Match v1.0.0
   * @param  string $func Function to call
   */
  
// XXX merge all calls to use this
  protected function dispatch(string $func) {
/*   XXX check to see if requested vars exist, throw error otherwise
          $sor = $this->request->getParam('sor');
          $sorId = $this->request->getParam('sorid');*/
    $matchgridId = (int)$this->request->getParam('matchgrid_id');
    
    try {
      $MatchService = new \App\Lib\Match\MatchService();
      
      $MatchService->connect();
      $MatchService->setConfig($matchgridId);
      
      $this->$func($MatchService);
      
      $MatchService->disconnect();
    }
    catch(\Exception $e) {
      $statusCode = 500;
      $this->result['error'] = $e->getMessage();
      Log::write('error', $e->getMessage());
    }
    
    $this->viewBuilder()->setLayout('rest');
    
    $this->response = $this->response->withStatus($this->statusCode);
    
    // Set the result data and render the default API response view
    $this->set('vv_result', $this->result);
    $this->render('response');
  }
  
// XXX docblock
  
  protected function doMatchRequest(bool $searchOnly=false) {
    $statusCode = 500;
    $result = [];
//      debug('people controller match');

// XXX need to expose api URL somewhere (https://server/match/api/matchgrid_id/) so
//     admins can configure other end
    $matchgridId = (int)$this->request->getParam('matchgrid_id');
    $sor = $this->request->getParam('sor');
// XXX We should do an authz check on $sor/$matchgridId, based on requester
//    and also verify they were provided
//    and also for all the other calls (current, remove, etc)
    $sorid = $this->request->getParam('sorid');
    // Request attributes are here (json body)
    $json = $this->request->input('json_decode');
// XXX for $searchOnly, attributes can come from GET, see $this->request->getQueryParams()
//     if we don't implement this at first commit throw NOT IMPLEMENTED 500 error if GET
    
// XXX walk through and add appropriate logging
//     should debugging be localized? probably not
    Log::write('debug', $sor . "/" . $sorid . ($searchOnly ? " Search" : " Match") . " request received for matchgrid " . $matchgridId);
    
    try {
// XXX Maybe move this test higher?
      if(empty($json)) {
        throw new \InvalidArgumentException('No JSON record found or body not successfully parsed');
      }
      
      $AttributeManager = new \App\Lib\Match\AttributeManager();
      $MatchService = new \App\Lib\Match\MatchService();
      
      $MatchService->connect();
      
      $AttributeManager->parseFromJSON($json);
      
      Log::write('debug', $sor . "/" . $sorid . " Obtaining configuration for matchgrid " . $matchgridId);
      $MatchService->setConfig($matchgridId);
      
// XXX should we start a transaction? and maybe call connect/disconnect from here
//     (poc did not set up transactions)
      
      if(!$searchOnly 
         && !$AttributeManager->getRequestedReferenceId()
         && ($curid = $MatchService->searchSorId($sor, $sorid))) {
        // If we already have a record for sor+sorid and no referenceId was
        // provided, this is an Update Match Attributes request.
        
        Log::write('debug', $sor . "/". $sorid . " Updating existing SOR attributes for Row ID " . $curid);
        
        $MatchService->updateSorAttributes($curid, $AttributeManager);
        
        $statusCode = 200;
      } elseif(!$searchOnly && $AttributeManager->getRequestedReferenceId()) {
        // Forced Reconciliation request. Skip the search and jump to the insert.
        // (attachReferenceId will insert or update as appropriate.)
        
        // If no attributes were provided in the JSON, then this is a Reassign
        // Reference Identifier request, which we handle basically the same way.
        // MatchService::update will figure out what to do.
        
        $referenceId = $MatchService->attachReferenceId($sor, $sorid, $AttributeManager, $AttributeManager->getRequestedReferenceId());
        
        $result = ['referenceId' => $referenceId];
        
        $statusCode = 200;
      } else {
        // Perform a search, and insert or update if not Search Only
        $results = $MatchService->searchReferenceId($sor, $sorid, $AttributeManager);
        
        if($results->count() == 0) {
          // No match
          
          if($searchOnly) {
            $statusCode = 404;
          } else {
            $referenceId = $MatchService->assignReferenceId($sor, $sorid, $AttributeManager);
            
            $result = ['referenceId' => $referenceId];
            
            $statusCode = 201;
          }
    // XXX or return 404 depending on read-only/read-write
        } elseif($results->getConfidenceMode() == ConfidenceModeEnum::Canonical) {
          // Exact match
          
          $refIds = $results->getReferenceIds();
          
          if(!empty($refIds[0])) {
            if(!$searchOnly) {
              $MatchService->attachReferenceId($sor, $sorid, $AttributeManager, $refIds[0]);
            }
            
            $result = ['referenceId' => $refIds[0]];
          }
          
          $statusCode = 200;
        } else {
          // Potential match
          
          // Pull the SOR configuration
          
          $SoR = TableRegistry::get('SystemsOfRecord');
          
// XXX custom finder?
// XXX this will throw 500 if $sor is not defined
// XXX maybe merge this into the authz check?
          $sorobj = $SoR->find('all')->where(['matchgrid_id' => $matchgridId, 'label' => $sor])->firstOrFail();
          
          if(!$searchOnly && $sorobj->resolution_mode == ResolutionModeEnum::External) {
            $statusCode = 202;
            
            $matchRequest = $MatchService->insertPending($sor, $sorid, $AttributeManager);
            
            $result['matchRequest'] = $matchRequest;
          } elseif($sorobj->resolution_mode == ResolutionModeEnum::Interactive) {
            $statusCode = 300;
            
            $result['candidates'] = $results->getResultsForJson();
          }
          // XXX else throw an error?
        }
      }
      
      $MatchService->disconnect();
    }
// try/catch and coerce errors into a 400 or 500 response
    catch(\InvalidArgumentException $e) {
      $statusCode = 400;
      $result['error'] = $e->getMessage();
      Log::write('error', $e->getMessage());
// XXX put the error in the json body somewhere?
    }
    catch(\RuntimeException $e) {
      $statusCode = 500;
      $result['error'] = $e->getMessage();
      Log::write('error', $e->getMessage());
    }
    catch(\Exception $e) {
      $statusCode = 500;
      $result['error'] = $e->getMessage();
      Log::write('error', $e->getMessage());
    }
    
    Log::write('debug', $sor . "/" . $sorid . " Preparing response with status code " . $statusCode);
    
    $this->viewBuilder()->setLayout('rest');
    
    $this->response = $this->response->withStatus($statusCode); // Can also pass a custom phrase
    
    // Set the result data and render the default API response view
    $this->set('vv_result', $result);
    $this->render('response');
  }

    // empty
//      debug($this->data);
    // this has server vars
//      debug($this->request->getServerParams());
    // empty
//      debug($this->request->getQuery());
//      debug($this->request->getQueryParams());
    // empty
//      debug($this->request->getData()); 
  
  /**
   * Handle an API Join Reference Identifiers request, ie: PUT /v1/referenceIds/id
   *
   * @since  COmanage Match v1.0.0
   * @param  MatchService $MatchService Match Service
   */
  
  protected function doMerge(\App\Lib\Match\MatchService $MatchService) {
// XXX check that value is provided
    // Reference ID we want to keep / merge to
    $targetId = $this->request->getParam('id');
    
    $json = $this->request->input('json_decode');
    
    if($targetId && !empty($json->referenceIds)) {
      $MatchService->merge($targetId, $json->referenceIds);
      
      $this->statusCode = 200;
    }
    /*
    if(!empty($this->request->getQuery('status'))) {
      // Obtain pending/resolved requests
      
// XXX should we filter_var getQuery? (for now it's not needed, but maybe if getRequests changed?)
// XXX should check that 'status' is set?
      $r = $MatchService->getRequests($this->request->getQuery('status'));
    } elseif(!empty($this->request->getQuery('referenceId'))) {
      // Obtain SOR Records request
      
      $r = $MatchService->getRequestsForReferenceId($this->request->getQuery('referenceId'));
    }
    
    $this->result['matchRequests'] = $r->getResultsForJson('pending');
    $this->statusCode = 200;*/
  }
  
  /**
   * Handle an API Match Request request, ie: GET /v1/matchRequest/id
   *
   * @since  COmanage Match v1.0.0
   * @param  MatchService $MatchService Match Service
   */
  
  protected function doViewMatchRequest(\App\Lib\Match\MatchService $MatchService) {
// XXX should check that 'id' is set?
    $results = $MatchService->getRequest((int)$this->request->getParam('id'));
    
    if($results->count() == 0) {
      // No such request ID
      $this->statusCode = 404;
      
      return;
    }
    
    // Parse the original request
    $origReq = $results->getResultsForJson('current');

    if(!empty($origReq['referenceId'])) {
      // This is a resolved request, so handle it a bit differently
      $this->statusCode = 200;
      $this->result = $origReq;
      
      return;
    }
    
// XXX it's plausible (but unlikely) that a pending match could becoume canonically resolvable
// after it has been submitted (eg: if some bad conflicting data was cleaned up)
    $this->statusCode = 300;
    
    // Extract the SOR and SORID
    $sor = $origReq['sorAttributes']['sor'];
    $sorid = null;
    
    foreach($origReq['sorAttributes']['identifiers'] as $id) {
      if($id['type'] == 'sor') {
        $sorid = $id['identifier'];
        break;
      }
    }
    
    // Use AttributeManager to parse the current record back into database format for searching
    $AttributeManager = new \App\Lib\Match\AttributeManager();
    // We have an array but parseFromJSON wants an object
    $AttributeManager->parseFromJSON(json_decode(json_encode($origReq)));
    
    $results = $MatchService->searchReferenceId($sor, $sorid, $AttributeManager);
    
    // Count could be 0 if we failed to match any rules at all (canonical or potential)
    if($results->count() > 0) {
      $this->result['candidates'] = $results->getResultsForJson('search');
    }
    
    // Insert the original request as "new"
    $origReq['referenceId'] = 'new';
    $this->result['candidates'][] = $origReq;
  }
  
  /**
   * Handle various API Match Requests requests, ie: GET /v1/matchRequests
   *
   * @since  COmanage Match v1.0.0
   * @param  MatchService $MatchService Match Service
   */
  
  protected function doViewMatchRequests(\App\Lib\Match\MatchService $MatchService) {
    if(!empty($this->request->getQuery('status'))) {
      // Obtain pending/resolved requests
      
// XXX should we filter_var getQuery? (for now it's not needed, but maybe if getRequests changed?)
// XXX should check that 'status' is set?
      $r = $MatchService->getRequests($this->request->getQuery('status'));
    } elseif(!empty($this->request->getQuery('referenceId'))) {
      // Obtain SOR Records request
      
      $r = $MatchService->getRequestsForReferenceId($this->request->getQuery('referenceId'));
    }
    
    $this->result['matchRequests'] = $r->getResultsForJson('pending');
    $this->statusCode = 200;
  }
  
// XXX docbock
  public function inventory() {
    $result = [];
    $statusCode = 200;
    
    $matchgridId = (int)$this->request->getParam('matchgrid_id');
    $sor = $this->request->getParam('sor');
    
    try {
      $MatchService = new \App\Lib\Match\MatchService();
      
      $MatchService->connect();
      $MatchService->setConfig($matchgridId);
      
      $result['sorids'] = $MatchService->getSorIds($sor);
      
      $MatchService->disconnect();
    }      
    catch(\Exception $e) {
      $statusCode = 500;
      $result['error'] = $e->getMessage();
      Log::write('error', $e->getMessage());
    }
    
    $this->viewBuilder()->setLayout('rest');
    
    $this->response = $this->response->withStatus($statusCode);
    
    // Set the result data and render the default API response view
    $this->set('vv_result', $result);
    $this->render('response');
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
    Log::write('debug', 'TierApiController::isAuthorized() request for ' . $user['username']);

    // Because we're using BasicAuthenticate, $user will have the record from api_users.
    
    // This is what the API User requested:
    $sor = $this->request->getParam('sor');
    $mgid = (int)$this->request->getParam('matchgrid_id');
    
    // Authorization is as follows:
    
    // (0) Make sure the Matchgrid is active and the requested SOR exists.
    
    if(!$this->cur_mg) {
      Log::write('debug', "TierApiController::isAuthorized() Requested matchgrid " . $mgid . " not found");
      throw new \Cake\Http\Exception\ForbiddenException("Requested matchgrid " . $mgid . " not found");
    }
    
    if($this->cur_mg->status != StatusEnum::Active) {
      Log::write('debug', "TierApiController::isAuthorized() Requested matchgrid " . $mgid . " is not Active");
      throw new \Cake\Http\Exception\ForbiddenException("Requested matchgrid " . $mgid . " is not Active");
    }
    
    if($sor && $mgid) {
      $this->loadModel('SystemsOfRecord');
      
      $count = $this->SystemsOfRecord->find()->where(['matchgrid_id' => $mgid, 'label' => $sor])->count();
      
      if($count == 0) {
        Log::write('debug', "TierApiController::isAuthorized() Requested SOR " . $sor . " not found");
        throw new \Cake\Http\Exception\ForbiddenException("Requested SOR " . $sor . " not found");
      }
    }
    
    // (1) A Platform API user ($user['matchgrid_id'] is NULL) may perform any action.
    
    if(!empty($user['username']) && !$user['matchgrid_id']) {
      Log::write('debug', 'TierApiController::isAuthorized() ' . $user['username'] . ' authorized as Platform API User');
      return true;
    }
    
    // (2) A Matchgrid API user ($user['matchgrid_id'] is NOT NULL, $user['system_of_record_id'] is NULL)
    //     may perform any action within the requested Matchgrid.
    
    if(!empty($user['username'])
       && !empty($user['matchgrid_id']) // This should always be 1 or greater since SERIAL starts at 1
       && !$user['system_of_record_id'] // This is empty for Matchgrid API users
       && $user['matchgrid_id'] == $mgid) {
      Log::write('debug', 'TierApiController::isAuthorized() ' . $user['username'] . ' authorized as Matchgrid API User for Matchgrid ' . $this->cur_mg->table_name . " (" . $this->cur_mg-> id . ")");
      return true;
    }
    
    // (3) A System of Record API user ($user['matchgrid_id'] is NOT NULL, $user['system_of_record_id'] is NOT NULL)
    //     may perform any action within the requested Matchgrid + SOR.
    
    if(!empty($user['username'])
       && !empty($user['matchgrid_id']) // This should always be 1 or greater since SERIAL starts at 1
       && !empty($user['system_of_record']['label'])
       && !empty($sor)
       && $user['matchgrid_id'] == $mgid
       && $sor == $user['system_of_record']['label']) {
      Log::write('debug', 'TierApiController::isAuthorized() ' . $user['username'] . ' authorized as System of Record API User for Matchgrid ' . $this->cur_mg->table_name . " (" . $this->cur_mg-> id . "), SOR " . $user['system_of_record']['label'] . " (" . $user['system_of_record_id']. ")");
      return true;
    }
    
    Log::write('debug', "TierApiController::isAuthorized() No authorization found for " . $user['username']);

    // XXX These are both equivalent and generate giant stack traces in the error.log
    // Can we catch them somehow and prevent them from rendering?
    // Note BasicAuthenticate failure (ie: password incorrect) also dumps a stack trace
    return false;
//    throw new \Cake\Http\Exception\ForbiddenException();
  }
  
  /**
   * Handle an API Reference Identifier (Match) request, ie: PUT /v1/people/sor/sorid
   *
   * @since  COmanage Match v1.0.0
   */
  
  public function match() {
    $this->doMatchRequest();
  }
  
  /**
   * Handle an Join Reference Identifiers request, ie: PUT /v1/referenceIds/id
   *
   * @since  COmanage Match v1.0.0
   */
  
// XXX what should the authz be on this?
  public function merge() {
    $this->dispatch('doMerge');
  }
  
  /**
   * Handle an API Delete Current Values request
   * 
   * @since  COmanage Match v1.0.0
   */
  
  public function remove() {
// XXX should authz for this be configurable? ie: perhaps only admins can do this, and not SORs
    $result = [];
    $statusCode = 200;
    
    $matchgridId = (int)$this->request->getParam('matchgrid_id');
    $sor = $this->request->getParam('sor');
    $sorId = $this->request->getParam('sorid');
    
    try {
      $MatchService = new \App\Lib\Match\MatchService();
      
      $MatchService->connect();
      $MatchService->setConfig($matchgridId);
      
      if(!$MatchService->remove($sor, $sorId)) {
        $statusCode = 404;
      }
      
      $MatchService->disconnect();
    }
// XXX Should we return 404 on NOT FOUND?
    catch(\Exception $e) {
      $statusCode = 500;
      $result['error'] = $e->getMessage();
      Log::write('error', $e->getMessage());
    }
    
    $this->viewBuilder()->setLayout('rest');
    
    $this->response = $this->response->withStatus($statusCode);
    
    // Set the result data and render the default API response view
    $this->set('vv_result', $result);
    $this->render('response');
  }
  
  /**
   * Handle an API Search-Only request, ie: POST or (not yet supported) GET /v1/people/sor/sorid
   *
   * @since  COmanage Match v1.0.0
   */
  
  public function search() {
// XXX make sure not to return pending records
    $this->doMatchRequest(true);
  }
  
  /**
   * Determine the (requested) current Matchgrid and make it available to the
   * rest of the application.
   *
   * @since  COmanage Match v1.0.0
   * @throws Cake\Datasource\Exception\RecordNotFoundException
   * @throws \InvalidArgumentException
   */
  
  protected function setMatchgrid() {
    // This overrides (and does not call) AppController::setMatchgrid since we
    // have more specific requirements here.
    
    // For now we can just trust the passed parameter since the first thing that
    // happens after we run is isAuthorized() will verify authz.
    $mgid = $this->request->getParam('matchgrid_id');
    
    if($mgid) {
      $this->loadModel('Matchgrids');
      
      // This throws Cake\Datasource\Exception\RecordNotFoundException which
      // we just let pass up the stack.
      $this->cur_mg = $this->Matchgrids->findById($mgid)->firstOrFail();
    }
  }
  
  /**
   * Handle an API Match Request request, ie: GET /v1/matchRequest/id
   *
   * @since  COmanage Match v1.0.0
   */
  
  public function viewMatchRequest() {
    $this->dispatch('doViewMatchRequest');
  }
  
  /**
   * Handle various API Match Requests requests, ie: GET /v1/matchRequests
   *
   * @since  COmanage Match v1.0.0
   */
  
  public function viewMatchRequests() {
    $this->dispatch('doViewMatchRequests');
  }
}