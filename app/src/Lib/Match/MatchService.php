<?php
/**
 * COmanage Match Match Service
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

namespace App\Lib\Match;

use Cake\Datasource\ConnectionInterface;
use Cake\Datasource\ConnectionManager;
use Cake\Log\Log;
use Cake\ORM\TableRegistry;
use Cake\Utility\Xml;

use \App\Lib\Enum\ConfidenceModeEnum;
use \App\Lib\Enum\SearchTypeEnum;

require(ROOT . DS . "vendor" . DS . "adodb" . DS . "adodb-php" . DS . "adodb-xmlschema03.inc.php");

class MatchService extends PostgresService {
  protected $mgConfig = null;
  protected $mgTable = "";
  
  /**
   * Insert a row for the specified record, and assign a Reference ID for it.
   * ie: Consider this a new record that does not match any existing record.
   * Should only be called after some form of search has verified no matching
   * records.
   *
   * @since  COmanage Match v1.0.0
   * @param  string           $sor        SOR Label
   * @param  string           $sorid      SOR Record ID
   * @param  AttributeManager $attributes Request Attributes
   * @return string                       Newly assigned Reference ID
   */
  
  public function assignReferenceId(string $sor, string $sorid, AttributeManager $attributes) {
    $referenceId = $this->generateReferenceId();
    Log::write('debug', $sor . "/" . $sorid . " Generated reference ID for request: " . $referenceId);
    
    $this->insert($sor, $sorid, $attributes, $referenceId);
    
    return $referenceId;
  }
  
  /**
   * Attach a Reference ID for the specified record, which may or may not already
   * be in the Matchgrid as a pending record.
   * 
   * @since  COmanage Match v1.0.0
   * @param  string           $sor         SOR Label
   * @param  string           $sorid       SOR Record ID
   * @param  AttributeManager $attributes  Request Attributes
   * @param  string           $referenceId Requested Reference ID, or "new" to assign a new Reference ID
   * @return string                        Newly assigned Reference ID
   */
  
  public function attachReferenceId(string $sor, string $sorid, AttributeManager $attributes, string $referenceId) {
    $refId = $referenceId;
    
    if($referenceId == 'new') {
      // Assign a new reference ID and upsert
      $refId = $this->generateReferenceId();
      
      Log::write('debug', $sor . "/" . $sorid . " Generated reference ID for request: " . $referenceId);
    } else {
      Log::write('debug', $sor . "/" . $sorid . " Attaching reference ID for request: " . $referenceId);
    }
    
    $this->upsert($sor, $sorid, $attributes, $refId);
    
    return $refId;
  }
  
  /**
   * Generate a Reference ID in accordance with the current configuration.
   * 
   * @since  COmanage Match v1.0.0
   * @return string Newly generated Reference ID
   */
  
  protected function generateReferenceId() {
// XXX read the matchgrid config and instantiate the appropriate backend
//     need to pass database config/connection to Sequence (or maybe to all, and they
//     can ignore it if not needed, eg UUID)
//     Note $this->dbc is available via PostgresService
// We could also recreate matchgrid with reference_id column type uuid (supported by postgres)
// Should we build matchgrid with the appropriate column type (int or uuid) and then make it not-changeable?

    $IdService = new \App\Lib\Identifier\Uuid;

    return $IdService->generate();
  }
  
  /**
   * Obtain a specified match request
   *
   * @since  COmanage Match v1.0.0
   * @param  int $id Match Request ID
   * @return ResultManager     Result Manager
   * @throws RuntimeException
   */
  
  public function getRequest(int $id) {
    $results = new ResultManager;
    
    $results->setConfig($this->mgConfig->attributes);
    
    $sql = "SELECT *
            FROM   " . $this->mgTable . "
            WHERE  id=?";
    
    $row = $this->dbc->GetRow($sql, [$id]);
    
    if($row === false) {
      throw new \RuntimeException($this->dbc->errorMsg());
    }
    
    $results->add($row);
    
    return $results;
  }
  
  /**
   * Obtain match requests of a given status.
   *
   * @since  COmanage Match v1.0.0
   * @param  string $status "pending" or "resolved"
   * @return ResultManager     Result Manager
   * @throws RuntimeException
   */
  
  public function getRequests(string $status) {
    $results = new ResultManager;
    
    $results->setConfig($this->mgConfig->attributes);
    
    $sql = "SELECT *
            FROM   " . $this->mgTable . "
            WHERE  resolution_time IS " . ($status == 'resolved' ? "NOT " : "") . " NULL";
    
    $stmt = $this->dbc->Prepare($sql);
    
    $r = $this->dbc->Execute($stmt);
    
    if(!$r) {
      throw new \RuntimeException($this->dbc->errorMsg());
    }
    
    while($row = $r->fetchRow()) {
      $results->add($row);
    }      
    
    return $results;
  }
  
  /**
   * Obtain match requests for a given Reference ID.
   *
   * @since  COmanage Match v1.0.0
   * @param  string $referenceId Reference ID
   * @return ResultManager     Result Manager
   * @throws RuntimeException
   */
  
  public function getRequestsForReferenceId(string $referenceId) {
    $results = new ResultManager;
    
    $results->setConfig($this->mgConfig->attributes);
    
    $sql = "SELECT *
            FROM   " . $this->mgTable . "
            WHERE  referenceid=?";
    
    $stmt = $this->dbc->Prepare($sql);
    
    $r = $this->dbc->Execute($stmt, [$referenceId]);
    
    if(!$r) {
      throw new \RuntimeException($this->dbc->errorMsg());
    }
    
    while($row = $r->fetchRow()) {
      $results->add($row);
    }      
    
    return $results;
  }
  
  /**
   * Obtain the current attributes for an SOR record.
   *
   * @since  COmanage Match v1.0.0
   * @param  string $sor   SOR Label
   * @param  string $sorid SOR Record Identifier
   * @return ResultManager     Result Manager
   * @throws RuntimeException
   */
  
  public function getSorAttributes(string $sor, string $sorid) {
    $results = new ResultManager;
    
    $results->setConfig($this->mgConfig->attributes);
    
    $sql = "SELECT *
            FROM   " . $this->mgTable . "
            WHERE  sor=?
            AND    sorid=?";
    
    $attrs = $this->dbc->GetRow($sql, [$sor, $sorid]);
    
    if($attrs === false) {
      throw new \RuntimeException($this->dbc->errorMsg());
    }
    
    $results->add($attrs);
    
    return $results;
  }
  
  /**
   * Obtain a list of all SOR IDs for a given SOR.
   *
   * @since  COmanage Match v1.0.0
   * @param  string $sor SOR Label
   * @return array       Array of SOR IDs, which may be empty if none found
   * @throws RuntimeException
   */
  
  public function getSorIds(string $sor) {
    $sql = "SELECT sorid
            FROM   " . $this->mgTable . "
            WHERE  sor=?";
    
    $sorids = $this->dbc->GetCol($sql, [$sor]);
    
    if($sorids === false) {
      throw new \RuntimeException($this->dbc->errorMsg());
    }
    
    return $sorids;
  }
  
  /**
   * Insert a new record into the Matchgrid.
   * 
   * @since  COmanage Match v1.0.0
   * @param  string           $sor         SOR Label
   * @param  string           $sorid       SOR Record ID
   * @param  AttributeManager $attributes  Request Attributes
   * @param  string           $referenceId Requested Reference ID, or "new" to assign a new Reference ID
   * @return string                        Row ID
   */

  protected function insert(string $sor, string $sorid, AttributeManager $attributes, string $referenceId=null) {
// XXX test for error on already existing SOR+SORID and handle "gracefully"
//     note attachReferenceId handles upsert for forced reconciliation request
//     what about attribute update request?
// XXX should we check that sor + sorid doesn't exist already (maybe in search())? The UNIQUE constraint should
//     throw an error if it does, can we catch that and coerce it into a more informative error?
//     Though if it's unreconciled we could replace it (PoC did that)
    
// XXX the poc did a delete/insert but that loses the original request time
    
    // Request time is now, resolution time is also now if a referenceId was specified.
    $requestTime = gmdate('Y-m-d H:i:s');
    $resolutionTime = ($referenceId ? $requestTime : null);
    
    $attrs = ['sor', 'sorid', 'referenceid', 'request_time', 'resolution_time'];
    $vals = [$sor, $sorid, $referenceId, $requestTime, $resolutionTime];
    
    // Walk the list of configured attributes and build a list
    foreach($this->mgConfig->attributes as $attr) {
      // Only add this attribute if there is a value specified
      $val = $attributes->getValueByAttribute($attr);
      
      if($val) {
        $attrs[] = $attr->name;
        $vals[] = $val;
      }
    }
    
    // "RETURNING id" is not portable SQL
// XXX should we be using adodb's parameter generator?
    $sql = "INSERT INTO " . $this->mgTable . " (" . implode(",", $attrs) . ")
            VALUES (" . str_repeat("?,", count($vals)-1) . "?)
            RETURNING id";
    
    $stmt = $this->dbc->Prepare($sql);
    
    $rowid = $this->dbc->GetOne($stmt, $vals);
    
    if(!$rowid) {
      Log::write('error', $this->dbc->errorMsg());
// XXX throw an exception
      print $this->dbc->errorMsg();
    }
    
    Log::write('debug', "Inserted new matchgrid entry at row ID " . $rowid);
    
    return $rowid;
  }
  
  /**
   * Insert a new, pending record into the Matchgrid.
   * 
   * @since  COmanage Match v1.0.0
   * @param  string           $sor         SOR Label
   * @param  string           $sorid       SOR Record ID
   * @param  AttributeManager $attributes  Request Attributes
   * @return string                        Row ID
   */
  
  public function insertPending(string $sor, string $sorid, AttributeManager $attributes) {
    return $this->insert($sor, $sorid, $attributes);
  }
  
  /**
   * Merge deprecated referenceIds to a primary ID.
   * 
   * @since  COmanage Match v1.0.0
   * @param  string $targetId     Target Reference ID (to keep)
   * @param  array  $referenceIds Array of deprecated referenceIds (to merge)
   * @throws RuntimeException
   */
  
  public function merge(string $targetId, array $referenceIds) {
// XXX this should at least generate a history record, if not update resolution_time
    $sql = "UPDATE " . $this->mgTable . "
            SET    referenceid=?
            WHERE  referenceid IN (" . str_repeat("?,", count($referenceIds)-1) . "?)";
    
    $vals = array_merge([$targetId], $referenceIds);
    
    $stmt = $this->dbc->Prepare($sql);
    
    if(!$this->dbc->Execute($stmt, $vals)) {
      throw new \RuntimeException($this->dbc->errorMsg());
    }
  }
  
  /**
   * Remove an entry from the matchgrid.
   *
   * @since  COmanage Match v1.0.0
   * @param  string $sor   SOR Label
   * @param  string $sorid SOR Record Identifier
   * @param  boolean       True if an entry was removed, false if no entry was found
   * @throws RuntimeException
   */

  public function remove(string $sor, string $sorid) {
    $sql = "DELETE
            FROM   " . $this->mgTable . "
            WHERE  sor=?
            AND    sorid=?
            RETURNING id"; // Postgres SQL Extension
    
    // This should only ever match zero or one rows
    $ret = $this->dbc->GetOne($sql, [$sor, $sorid]);
    
    if($ret === false) {
      throw new \RuntimeException($this->dbc->errorMsg());
    }
    
    return !empty($ret);
  }

  /**
   * Perform a search of the matchgrid according to the current configuration.
   *
   * @since  COmanage Match v1.0.0
   * @param  ConfidenceModeEnum $mode        Confidence Mode
   * @param  string             $sor         SOR Label
   * @param  string             $sorid       SOR ID
   * @param  AttributeManager   $attributes  Search attibutes
   * @param  string             $referenceId Reference ID, if known
   * @return ResultManager                   Result Manager
   * @throws LogicException
   * @throws RuntimeException
   */
  
  protected function search(string $mode,
                            string $sor,
                            string $sorid,
                            AttributeManager $attributes,
                            string $referenceId=null) {   // XXX do we need this?
    $results = new ResultManager;
    
    $results->setConfidenceMode($mode);
    $results->setConfig($this->mgConfig->attributes);
    // XXX if $referenceId is provided, should we only look for sor+sorid+referenceid (ignoring $attributes?)
    
    $ruleObjs = ($mode == ConfidenceModeEnum::Canonical ? "canonical" : "potential") . "_rules";
    
    Log::write('debug', $sor . "/" . $sorid . " Searching with confidence mode " . $mode);
    
    foreach($this->mgConfig->$ruleObjs as $rule) {
// XXX need to implement strtolower, preg_replace, etc (see PoC buildAttributeSql)
      $sql = "SELECT *
              FROM   " . $this->mgTable . "
              WHERE  referenceid IS NOT NULL";  // Don't match pending requests
      
      $vals = [];
      
      foreach($rule->rule_attributes as $ruleattr) {
        if($ruleattr->search_type == SearchTypeEnum::Skip) {
          continue;
        }
        
        // If we don't have a value for this attribute then we can't process this rule
        $val = $attributes->getValueByAttribute($ruleattr->attribute);
        
        if(!$val) {
          Log::write('debug', $sor . "/" . $sorid . " No value found for attribute " . $ruleattr->attribute->name . " skipping rule " . $rule->name);
          continue 2;
        }
        
        
        $andclause = "";
        $colclause = "";
        
        // The column name
        $colclause = $ruleattr->attribute->name;
        
  // XXX we only want search_type=E for canonical rules (should we enforce this here, or just at config time?)
  // XXX complain if there are no Exact rules? Maybe in the UI during configuration?
  // XXX document in wiki https://spaces.at.internet2.edu/display/COmanage/Match+Attributes
  //     how we handle all this
        switch($ruleattr->search_type) {
          case SearchTypeEnum::Distance:
            $maxdistance = (int)($ruleattr->attribute->search_distance)+1;
            $andclause = "LEVENSHTEIN_LESS_EQUAL("
                       . $colclause 
                       . ",?,"
                       . $ruleattr->attribute->search_distance
                       . ") < "
                       . $maxdistance;
            break;
          case SearchTypeEnum::Exact:
// XXX should we be using adodb's parameter generator?
            $andclause = $colclause . "=?";
            break;
          case SearchTypeEnum::Substring:
// XXX document that initial position is 1, not 0 (ie: from 1 for 3 = SMI for SMITH)
            $andclause = "SUBSTRING("
                       . $colclause
                       . " FROM "
                       . $ruleattr->attribute->search_substr_from
                       . " FOR "
                       . $ruleattr->attribute->search_substr_for
                       . ") = SUBSTRING(? FROM "
                       . $ruleattr->attribute->search_substr_from
                       . " FOR "
                       . $ruleattr->attribute->search_substr_for
                       . ")";
            break;
          default:
            throw new LogicException(__('matchgrid.er.search_type', [$ruleattr->search_type]));
            break;
        }
        
        $sql .= " AND " . $andclause;
        $vals[] = $val;
      }
      
// XXX Maybe add a special setting to enable logging of SQL?
// XXX add timing on SQL queries? or overall transaction?
LOG::write('debug', $sor . "/" . $sorid . " SQL: " . $sql);
      $stmt = $this->dbc->Prepare($sql);
      
      $r = $this->dbc->Execute($stmt, $vals);
      
      if(!$r) {
        throw new \RuntimeException($this->dbc->errorMsg());
      }
      
      $count = 0;
      
      while($row = $r->fetchRow()) {
        $results->add($row);
        $count++;
      }
      
      Log::write('debug', $sor . "/" . $sorid . " Matched " . $count . " candidate(s) using rule " . $rule->name);
      
      if($mode == ConfidenceModeEnum::Canonical && $count > 0) {
        // We stop processing Canonical rules if any match
        break;
      }
    }
    
    return $results;

    // XXX review POC for additional logic implemented in searchDatabase() and buildAttributeSql()
  }
  
  /**
   * Attempt to obtain a reference ID based on search attributes.
// XXX should this be renamed? @return is ResultManager, not ReferenceId(string)
   *
   * @since  COmanage Match v1.0.0
   * @param  string           $sor        Requesting System of Record
   * @param  string           $sorid      Requesting SOR's Identifier
   * @param  AttributeManager $attributes Attribute Manager, holding search attributes
   * @return ResultManager Result Manager
   */
  
// XXX maybe the public function should be "search" (and "insert"), and the private
// functions should be doSearch/doInsert, or similar
  public function searchReferenceId(string $sor, string $sorid, AttributeManager $attributes) {
//      Log::write('debug', "Match request received for matchgrid " . $matchgridId . ": " . $sor . "/" . $sorid);
    
// throw error if not obtained
    // First try canonical matches
    $canonicalMatches = $this->search(ConfidenceModeEnum::Canonical, $sor, $sorid, $attributes);//, $referenceId);
    
// XXX add some logging on match candidates? or maybe in search()
    switch($canonicalMatches->count()) {
      case 1:
        // Exact match, return
        return $canonicalMatches;
        break;
      case 0:
        // Fall through and try potential matches
        break;
      default:
        // Multiple canonical matches: demote to potential
        $canonicalMatches->setConfidenceMode(ConfidenceModeEnum::Potential);
// XXX should we continue with other potential rules and merge results?
        return $canonicalMatches;
        break;
    }
    
    // Next try potential matches
    $potentialMatches = $this->search(ConfidenceModeEnum::Potential, $sor, $sorid, $attributes);
    
    return $potentialMatches;
  }
  
  /**
   * Search for an existing record for $sor + $sorid.
   *
   * @since  COmanage Match v1.0.0
   * @param  string $sor   Requesting System of Record
   * @param  string $sorid Requesting SOR's Identifier
   * @return int           Row ID
   */
  
  public function searchSorId(string $sor, string $sorid) {
// XXX need to implement strtolower, preg_replace, etc (see PoC buildAttributeSql)
    $sql = "SELECT id
            FROM   " . $this->mgTable . "
            WHERE  sor=?
            AND    sorid=?";
    
    $vals = [$sor, $sorid];
    
    $stmt = $this->dbc->Prepare($sql);
    
    $r = $this->dbc->GetOne($stmt, $vals);
    
    return $r;
    
//      Log::write('debug', $sor . "/" . $sorid . " Matched " . $count . " candidate(s) using rule " . $rule->name);
  }
  
  /**
   * Obtain and store the configuration for the specified matchgrid.
   *
   * @since  COmanage Match v1.0.0
   * @param int $matchgridId Matchgrid ID
   */
  
  public function setConfig(int $matchgridId) {
    $Matchgrids = TableRegistry::get('Matchgrids');
    
// XXX what error does this throw if not found?
    $this->mgConfig = $Matchgrids->findById($matchgridId)
                                 ->contain(['Attributes' => 'AttributeGroups',
                                            'CanonicalRules' => [
// XXX we already pull attributes above, but this makes it easier to access them in search()
                                              'RuleAttributes' => ['Attributes' => 'AttributeGroups'],
                                              'sort' => ['CanonicalRules.ordr' => 'ASC']
                                            ],
                                            'PotentialRules' => [
                                              'RuleAttributes' => ['Attributes' => 'AttributeGroups'],
                                              'sort' => ['PotentialRules.ordr' => 'ASC']
                                            ]])
                                 ->firstOrFail();
    
// XXX prefix should be inserted in parent call? or maybe as virtual field?
// XXX throw an error if matchgrid is not active
    $this->mgTable = "mg_" . $this->mgConfig->table_name;
  }
  
  /**
   * Update an existing Matchgrid record.
   * 
   * @since  COmanage Match v1.0.0
   * @param  string           $rowid       Row ID
   * @param  AttributeManager $attributes  Request Attributes
   * @param  string           $referenceId Requested Reference ID
   * @return string                        Row ID
   * @throws RuntimeException
   */
  
  protected function update(string $rowid, AttributeManager $attributes, string $referenceId=null) {
// XXX note update doesn't allow sor/sorid to be changed
// XXX create a history record
    // We don't update request time
    $resolutionTime = ($referenceId ? gmdate('Y-m-d H:i:s') : null);
    
    $attrs = ['referenceid', 'resolution_time'];
    $vals = [$referenceId, $resolutionTime];
    
    // Walk the list of configured attributes and build a list, but only if attributes
    // were provided in the request. (eg: Reassign Reference Identifier does not require
    // attributes to be provided.)
    
    if($attributes->attributesAvailable()) {
      foreach($this->mgConfig->attributes as $attr) {
        // Only add this attribute if there is a value specified
        $val = $attributes->getValueByAttribute($attr);
        
        if($val) {
          $attrs[] = $attr->name;
          $vals[] = $val;
        }
      }
    }
    
    $sql = "UPDATE " . $this->mgTable . "
            SET ";
    
    foreach($attrs as $a) {
      $sql .= $a . "=?,";
    }
    
    // Toss the last comma
    $sql = rtrim($sql, ",");
    
    $sql .= " WHERE id=?";
    $vals[] = $rowid;
    
    $stmt = $this->dbc->Prepare($sql);
    
    if(!$this->dbc->Execute($stmt, $vals)) {
      throw new \RuntimeException($this->dbc->errorMsg());
    }
   
    Log::write('debug', "Updated matchgrid entry at row ID " . $rowid);
    
    // Return $rowid for consistency with insert()
    return $rowid;
  }
  
  /**
   * Update the Attributes associated with an existing Matchgrid record.
   * 
   * @since  COmanage Match v1.0.0
   * @param  string           $rowid       Row ID
   * @param  AttributeManager $attributes  Request Attributes
   * @return string                        Row ID
   * @throws RuntimeException
   */
  
  public function updateSorAttributes(string $rowid, AttributeManager $attributes) {
    return $this->update($rowid, $attributes);
  }
  
  /**
   * Insert or update a record in the Matchgrid.
   * 
   * @since  COmanage Match v1.0.0
   * @param  string           $sor         SOR Label
   * @param  string           $sorid       SOR Record ID
   * @param  AttributeManager $attributes  Request Attributes
   * @param  string           $referenceId Requested Reference ID, or "new" to assign a new Reference ID
   * @return string                        Row ID
   */

  protected function upsert(string $sor, string $sorid, AttributeManager $attributes, string $referenceId=null) {
    // Dispatch to insert() or update()

// XXX This should be a SELECT .. FOR UPDATE, but only if we're in a transaction
    $sql = "SELECT id
            FROM   " . $this->mgTable . "
            WHERE  sor=" . $this->dbc->Param('a') . "
            AND    sorid=" . $this->dbc->Param('b');
    
    $stmt = $this->dbc->Prepare($sql);
    
    $rowid = $this->dbc->GetOne($stmt, [$sor, $sorid]);
    
    if($rowid) {
      return $this->update($rowid, $attributes, $referenceId);
    } else {
      return $this->insert($sor, $sorid, $attributes, $referenceId);
    }
  }
}
