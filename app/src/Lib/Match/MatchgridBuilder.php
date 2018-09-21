<?php
/**
 * COmanage Match Matchgrid Builder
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
use Cake\Utility\Xml;

require(ROOT . DS . "vendor" . DS . "adodb" . DS . "adodb-php" . DS . "adodb-xmlschema03.inc.php");

class MatchgridBuilder {
  /**
   * Build the requested Matchgrid.
   *
   * @since  COmanage Match v1.0.0
   * @param  string $tablename  Name of Matchgrid table
   * @param  array  $attributes Array of Attributes
   */
  
  public function build(string $tablename, array $attributes) {
    // Connect to the database
    $dbc = $this->connect();
    
    // Convert the configuration given into an ADOdb AXMLS document
    $xml = $this->configToSchema($dbc, $tablename, $attributes);
    
    // Execute the XML schema
    $this->runSchema($dbc, $xml);
    
    // Disconnect
    $dbc->Disconnect();
  }
  
  /**
   * Convert a Matchgrid Attribute configuration into an ADODB schema.
   * 
   * @since  COmanage Match v1.0.0
   * @param  ADOConnection $dbc        ADOdb Connection Object
   * @param  string        $tablename  Name of Matchgrid table
   * @param  array         $attributes Array of Attributes
   * @return string                    XML Document holding schema
   */
  
  protected function configToSchema($dbc, string $tablename, array $attributes) {
    // We use Cake's XML library because it's simpler to work with.
    // This requires constructing an array.
    
    // There are various mandatory columns that we hardcode here.
    $fields = [
      // Primary Key
      [
        '@name' => 'id',
        '@type' => 'I',
        'key' => [],
        'autoincrement' => []
      ],
      // XXX maybe SOR Label and ID should be UI configured so @size can be set?
      // SOR Label
      [
        '@name' => 'sor',
        '@type' => 'C',
        '@size' => '64'
      ],
      // See also ResultManager::getResultsForJson special handling
      // SOR ID
      [
        '@name' => 'sorid',
        '@type' => 'C',
        '@size' => '64'
      ],
      // Reference ID
      [
        '@name' => 'referenceid',
        '@type' => 'C',
        '@size' => '64'
      ],
      // Request Time
      [
        '@name' => 'request_time',
        '@type' => 'T'
      ],
      // Resolution Time
      [
        '@name' => 'resolution_time',
        '@type' => 'T'
      ]
    ];
    
    // Add in the configured fields
    foreach($attributes as $attr) {
      $fields[] = [
        '@name' => $attr->name,
        // XXX everything is a varchar because we don't have a configuration option for field type
        '@type' => 'C',
        '@size' => '80'
      ];
    }
    
    // Configure indexes. id should be auto-generated since it is a primary key.
    $i = 1;
    $indexes = [
      [
        '@name' => 'matchgrid_i'.$i++,
        'col' => 'sor'
      ],
      [
        '@name' => 'matchgrid_i'.$i++,
        'col' => 'sorid'
      ],
      [
        '@name' => 'matchgrid_i'.$i++,
        'col' => ['sor','sorid'],
        'unique' => []
      ],
      [
        '@name' => 'matchgrid_i'.$i++,
        'col' => 'referenceid'
      ],
      /* The XML Schema can't handle the specification of NULLS FIRST, so we
         need to create that index manually.
      [
        '@name' => 'matchgrid_i'.$i++,
        'col' => 'resolution_time',
// Need custom SQL for this (flag @POSTGRESSPECIFIC ?)
//          'nulls first' => []
      ]*/
    ];
    
    $dict = NewDataDictionary($dbc);
    // XXX we could skip the $i++ for index names and just use the attribute names matchgrid_attr_sor
    //     (since these shouldn't get renamed by admins)
    // createIndexSql also generates a DROP INDEX if we pass REPLACE, however (contrary to
    // the documentation at http://adodb.org/dokuwiki/doku.php?id=v5:dictionary:createindexsql)
    // we can't add NULLS FIRST this way.
    $sql = $dict->createIndexSql('matchgrid_i'.$i++, $tablename, 'resolution_time', ['REPLACE']);
    
    $sql[1] = rtrim($sql[1], ")") . " NULLS FIRST)";
    
    // Add in indexes for configured fields
    foreach($attributes as $attr) {
      $indexes[] = [
        // We use the Entity ID to provide some level of reproducibility
        '@name' => 'matchgrid_attr_id'.$attr->id,
        'col' => $attr->name
      ];
    }
    
    // Assemble the schema (ADOdb AXMLS format)
    $schema = [
      'schema' => [
        '@version' => '0.3',
        'table' => [
          '@name' => $tablename,
          'field' => $fields,
          'index' => $indexes
        ],
        'sql' => [
          'query' => $sql
        ]
      ]
    ];
    
    // Convert the schema to XML
    $xobj = \Cake\Utility\Xml::fromArray($schema, array('format' => 'tags'));
    
    return $xobj->asXML();
  }
  
  /**
   * Connect to the Database.
   * 
   * @since  COmanage Match v1.0.0
   * @throws RuntimeException
   */
  
  protected function connect() {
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
    $dbc = ADONewConnection('postgres9');

    if(!$dbc->Connect($cfg['host'],
                     $cfg['username'],
                     $cfg['password'],
                     $cfg['database'])) {
      throw new \RuntimeException(__('match.er.db.connect', [$dbc->ErrorMsg()]));
    }
    
    return $dbc;
  }
  
  /**
   * Run the specified ADOdb Schema.
   * 
   * @since  COmanage Match v1.0.0
   * @param  ADOConnection $dbc        ADOdb Connection Object
   * @param  string        $xml        XML document, returned by configToSchema
   */
  
  protected function runSchema($dbc, string $xml) {
    $schema = new \adoSchema($dbc);
    
    // ParseSchema is generating bad SQL for Postgres. eg:
    //  ALTER TABLE cm_cos ALTER COLUMN id SERIAL
    // which (1) should be ALTER TABLE cm_cos ALTER COLUMN id TYPE SERIAL
    // and (2) SERIAL isn't usable in an ALTER TABLE statement
    // So we continue on error
    // See also CO-1570, etc
    $schema->ContinueOnError(true);
    
    // Parse the XML schema we were passed
    $sql = $schema->ParseSchemaString($xml);
    
    switch($schema->ExecuteSchema($sql)) {
      case 2: // !!!
//            $this->out(__('Database schema update successful'));
        break;
      default:
//            $this->out(__('Possibly failed to update database schema'));
        break;
    }
    
    // XXX After CO-1570 is addressed we should return true/false (or throw an
    // exception on error) so an error message can percolate back up the stack.
  }
}
