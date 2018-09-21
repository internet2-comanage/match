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

class PostgresService {
  protected $dbc = null;
  
  /**
   * Connect to the configured database.
   *
   * @since  COmanage Match v1.0.0
   * @return AdoConnection ADOdb Database Connection object
   * @throws RuntimeException
   */
  
  public function connect() {
    // There's some overlap between here and DatabaseShell.
    
    // Use the ConnectionManager to get the database config to pass to adodb.
    $db = ConnectionManager::get('default');

    // $db is a ConnectionInterface object
    $cfg = $db->config();
    
    // We only support Postgres (at least for now)
    if($cfg['driver'] != "Cake\Database\Driver\Postgres") {
      throw new \RuntimeException(__('match.er.db.driver' , [ $cfg['driver'] ]));
    }
    
    // // This really imples postgres8+
    $this->dbc = ADONewConnection('postgres9');

    if(!$this->dbc->Connect($cfg['host'],
                            $cfg['username'],
                            $cfg['password'],
                            $cfg['database'])) {
      throw new \RuntimeException(__('match.er.db.connect', [$this->dbc->ErrorMsg()]));
    }
    
    // We only want keys based on column names
    $this->dbc->setFetchMode(ADODB_FETCH_ASSOC);
    
    return $this->dbc;
  }
  
  /**
   * Disconnect from the database.
   *
   * @since  COmanage Match v1.0.0
   */
  
  public function disconnect() {
    if($this->dbc) {
      $this->dbc->Disconnect();
    }
  }
}