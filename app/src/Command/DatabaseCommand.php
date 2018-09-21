<?php
/**
 * COmanage Match Database Command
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

namespace App\Command;

require(ROOT . DS . "vendor" . DS . "adodb" . DS . "adodb-php" . DS . "adodb-xmlschema03.inc.php");
  
use Cake\Console\Arguments;
use Cake\Console\Command;
use Cake\Console\ConsoleIo;
use Cake\Datasource\ConnectionInterface;
use Cake\Datasource\ConnectionManager;

class DatabaseCommand extends Command {
  /**
   * Execute the Database Command.
   *
   * @since  COmanage Match v1.0.0
   * @param  Arguments $args Command Arguments
   * @param  ConsoleIo $io   Console IO
   */
  
  public function execute(Arguments $args, ConsoleIo $io) {
    // Database schema management. We use adodb rather than Cake's migrations
    // (phinx) because migrations make development annoying (want to add a field
    // to a table after you've created it? that's a new migration!), and can't
    // provide a single representation of a given table (since you're recording
    // diffs, not desired end state).
    
    // Use the ConnectionManager to get the database config to pass to adodb.
    $db = ConnectionManager::get('default');
    
    // $db is a ConnectionInterface object
    $cfg = $db->config();
    
    // We only support Postgres (at least for now)
    if($cfg['driver'] != "Cake\Database\Driver\Postgres") {
      // We could also use $this->abort(), but then we'd have to $io->out the error
      throw new \RuntimeException(__('match.er.db.driver' , [ $cfg['driver'] ]));
    }
    
    // This ADOdb label actually supports postgres 8+, but Match requires 9.1 or latergamma681
    
    $dbc = ADONewConnection('postgres9');
    
    if(!$dbc->Connect($cfg['host'],
                      $cfg['username'],
                      $cfg['password'],
                      $cfg['database'])) {
      throw new \RuntimeException(__('match.er.db.connect', [$dbc->ErrorMsg()]));
    }
    
    $schemaFile = ROOT . DS . 'config' . DS . 'schema' . DS . 'schema.xml';
    
    if(!is_readable($schemaFile)) {
      throw new \RuntimeException(__('match.er.file', [$schemaFile]));
    }
    
    $io->out(__('match.cmd.db.schema', [$schemaFile]));
    
    $schema = new \adoSchema($dbc);
    // ParseSchema is generating bad SQL for Postgres. eg:
    //  ALTER TABLE cm_cos ALTER COLUMN id SERIAL
    // which (1) should be ALTER TABLE cm_cos ALTER COLUMN id TYPE SERIAL
    // and (2) SERIAL isn't usable in an ALTER TABLE statement
    // So we continue on error (CO-1570)
    $schema->ContinueOnError(true);
    
    // If we add support for MySQL, check to see if the translation from
    // boolean to TINYINT performed by Registry is still required.
    $sql = $schema->ParseSchema($schemaFile);
    
    switch($schema->ExecuteSchema($sql)) {
      case 2: // !!!
        $io->out(__('match.cmd.db.ok'));
        break;
      default:
        $io->out(__('match.er.db.schema'));
        break;
    }
    
    $dbc->Disconnect();
    
    // We might run bin/cake schema_cache clear or
    // bin/cake schema_cache build --connection default
    // but so far we don't have an example indicating it's needed.
  }
}
