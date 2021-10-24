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

use Cake\Datasource\ConnectionManager;
use Cake\Datasource\EntityInterface;

use Doctrine\DBAL\Connection as DBALConnection;
use Doctrine\DBAL\DBALException;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Schema\Comparator;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\SchemaException;

class MatchgridBuilder {
  /**
   * Build the requested Matchgrid.
   *
   * @since  COmanage Match v1.0.0
   * @param EntityInterface $Matchgrid  Matchgrid Object
   * @param array $attributes           Array of Attributes
   * @param bool $indexes               Whether to build indexes (disable for bulk loading only)
   * @throws SchemaException|DBALException|Exception
   */
  
  public function build(EntityInterface $Matchgrid, array $attributes, bool $indexes=true): void
  {
    // Connect to the database
    $dbc = $this->connect();

    // Build and execute the schema
    $this->configToSchema($dbc, $Matchgrid, $attributes, $indexes);
  }

  /**
   * Convert a Matchgrid Attribute configuration into a DBAL schema.
   *
   * @since  COmanage Match v1.0.0
   * @param DBALConnection $dbc         DBAL Connection Object
   * @param EntityInterface $Matchgrid  Matchgrid Object
   * @param array $attributes           Array of Attributes
   * @param bool $indexes               Whether to build indexes (disable for bulk loading only)
   * @throws SchemaException
   */

  protected function configToSchema(
    DBALConnection $dbc,
    EntityInterface $Matchgrid,
    array $attributes,
    bool $indexes=true): void
  {
    // Unlike ADOdb, there is no native DBAL format. We could create a JSON
    // document similar to what DatabaseCommand uses, but the use case is just
    // different enough that it's not really worth the effort at the moment.
    
    // Just let any errors bubble up the stack.
    
    $schema = new Schema();
    
    // Create the table
    $table = $schema->createTable($Matchgrid->prefixed_table_name);

    // For type definitions see https://www.doctrine-project.org/projects/doctrine-dbal/en/latest/reference/types.html#types

    // There are various mandatory columns that we hardcode here.
    $table->addColumn("id", "integer", ['autoincrement' => true, 'notnull' => true]);
    // Maybe SOR Label and ID should be UI configured so length can be set?
    $table->addColumn("sor", "string", ['length' => 64, 'notnull' => true]);
    // See also ResultManager::getResultsForJson special handling
    $table->addColumn("sorid", "string", ['length' => 64, 'notnull' => true]);
    $table->addColumn("referenceid", "string", ['length' => 64, 'notnull' => false]);
    $table->addColumn("request_time", "datetime", ['notnull' => true]);
    $table->addColumn("resolution_time", "datetime", ['notnull' => false]);
    
    // Add in the configured fields
    foreach($attributes as $attr) {
      // XXX everything is a varchar because we don't have a configuration option for field type
      $table->addColumn($attr->name, "string", ['length' => 80, 'notnull' => false]);
    }
    
    $table->setPrimaryKey(["id"]);
    
    // Track which attributes need case insensitive indexes
    $ciAttrs = [];
    
    if($indexes) {
      // Since index names need to be unique across the schema, we'll use the
      // matchgrid ID to make the names unique.
      
      // $flags and $options as passed to Index(), but otherwise undocumented
      $flags = [];
      $options = [];
      $indexPrefix = "matchgrid_" . $Matchgrid->id;

      $i = 1;
      
      // Start with the standard indexes
      $indexLabel = $indexPrefix . "_i";
      $table->addIndex(['sor'], $indexLabel.$i++, $flags, $options);
      $table->addIndex(['sorid'], $indexLabel.$i++, $flags, $options);
      $table->addUniqueIndex(['sor', 'sorid'], $indexLabel.$i++, $options);
      $table->addIndex(['referenceid'], $indexLabel.$i++, $flags, $options);
      $table->addIndex(['resolution_time'], $indexLabel.$i++, $flags, $options);
      
      // Add in indexes for configured fields
      foreach($attributes as $attr) {
        // We use the Entity ID to provide some level of reproducibility
        $indexName = $indexPrefix . '_attr_id' . $attr->id;

        $table->addIndex([$attr->name], $indexName, $flags, $options);

        if(!$attr->case_sensitive) {
          $ciAttrs[$indexName] = $attr->name;
        }
      }
    }
    
    // We're done with the table assembly, so move on to running the schema.
    
    // This is the SQL that represents the desired state of the database
    $toSql = $schema->toSql($dbc->getDatabasePlatform());
    
    // SchemaManager provides info about the database
    $sm = $dbc->createSchemaManager();
    
    // This is the current database representation
    $curSchema = $sm->createSchema();

    $fromSql = $curSchema->toSql($dbc->getDatabasePlatform());
    
    $comparator = new Comparator();
    $schemaDiff = $comparator->compare($curSchema, $schema);
    
    $diffSql = $schemaDiff->toSaveSql($dbc->getDatabasePlatform());
    
    // We don't start a transaction since in general we always want to move to
    // the desired state, and if we fail in flight it's probably a bug that
    // needs to be fixed.
    
    foreach($diffSql as $sql) {
      $matches = false;
      if(preg_match("/^CREATE INDEX .* \(resolution_time\)$/", $sql)) {
        // We need the resolution_time index to sort NULLS FIRST, and this is
        // currently the least painful way to do it
        $sql = rtrim($sql, ")") . " NULLS FIRST)";
      } elseif(preg_match("/^CREATE INDEX (\w+) ON .*/", $sql, $matches)) {
        // If we're creating an index on a case insensitive attribute, swap out
        // the SQL for a lower cased index
        if(!empty($ciAttrs[ $matches[1] ])) {
          $attr = $ciAttrs[ $matches[1] ];
          // Not ideal to hardcode SQL, but this should be pretty portable.
          // Note the validation rule for table_name and attr is pretty restrictive,
          // so we don't need to SQL escape them. Similarly, we create the index
          // name above.
          // We use IF NOT EXISTS to avoid errors on rebuilding the matchgrid,
          // however a better long term solution would be to add native support to
          // DBAL for expression in index creation (CO-2217).
          $sql = "CREATE INDEX IF NOT EXISTS " . $matches[1] . " ON " . $Matchgrid->prefixed_table_name . " (LOWER(" . $attr . "))";
        }
      }

      // $stmt just returns the query string so we don't bother examining it
      $stmt = $dbc->executeQuery($sql);
    }
  }

  /**
   * Connect to the Database.
   *
   * @since  COmanage Match v1.0.0
   * @return DBALConnection
   * @throws DBALException|Exception
   */
  
  protected function connect(): DBALConnection
  {
    // There's some overlap between here and DatabaseCommand.
    
    // Use the ConnectionManager to get the database config to pass to adodb.
    $db = ConnectionManager::get('default');
    
    // $db is a ConnectionInterface object
    $cfg = $db->config();
    
    // We only support Postgres (at least for now)
    if($cfg['driver'] !== "Cake\Database\Driver\Postgres") {
      throw new \RuntimeException(__('match.er.db.driver' , [ $cfg['driver'] ]));
    }

    // Map CAKE DB drivers to PHP DB drivers
    $driver = [
      'Cake\Database\Driver\Postgres' => 'pdo_pgsql',
      'Cake\Database\Driver\Mysql' => 'pdo_mysql',
    ];
    
    $cfargs = [
      'dbname'   => $cfg['database'],
      'user'     => $cfg['username'],
      'password' => $cfg['password'],
      'host'     => $cfg['host'],
      'driver'   => $driver[ $cfg['driver'] ]
    ];
    
    return DriverManager::getConnection($cfargs);
  }
}
