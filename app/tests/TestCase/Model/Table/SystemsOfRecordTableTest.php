<?php
/**
 * COmanage Match Systems of Record Table Test
 *
 *  Portions licensed to the University Corporation for Advanced Internet
 *  Development, Inc. ("UCAID") under one or more contributor license agreements.
 *  See the NOTICE file distributed with this work for additional information
 *  regarding copyright ownership.
 *
 *  UCAID licenses this file to you under the Apache License, Version 2.0
 *  (the "License"); you may not use this file except in compliance with the
 *  License. You may obtain a copy of the License at:
 *
 *  http://www.apache.org/licenses/LICENSE-2.0
 *
 *  Unless required by applicable law or agreed to in writing, software
 *  distributed under the License is distributed on an "AS IS" BASIS,
 *  WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 *  See the License for the specific language governing permissions and
 *  limitations under the License.
 *
 * @link          http://www.internet2.edu/comanage COmanage Project
 * @package       match
 * @since         COmanage Match v1.0.0
 * @license       Apache License, Version 2.0 (http://www.apache.org/licenses/LICENSE-2.0)
 *
 */

namespace App\Test\TestCase\Model\Table;

use App\Lib\Enum\ResolutionModeEnum;
use Cake\ORM\TableRegistry;

/**
 * SystemsOfRecordTable tests.
 */
class SystemsOfRecordTableTest extends AbstractTableTestCase {

  public $fixtures = ['app.Matchgrids', 'app.SystemsOfRecord'];

  /**
   * {@inheritdoc}
   */
  public function getTable() {
    return TableRegistry::getTableLocator()->get('systems_of_record');
  }

  /**
   * Test table initialization.
   *
   * @return void
   */
  public function testInitialize() {
    $table = $this->getTable();

    $this->assertInstanceOf('App\Model\Table\SystemsOfRecordTable', $table);

    $this->assertTrue($table->hasBehavior('Timestamp'));

    $this->assertHasMany('App\Model\Table\ApiUsersTable', 'ApiUsers');

    $this->assertBelongsTo('App\Model\Table\MatchgridsTable', 'Matchgrids');

    $this->assertEquals('label', $table->getDisplayField());

    $this->assertEquals('matchgrid_id', $table->getPrimaryLink());
    $this->assertTrue($table->requiresMatchgrid());

    $expected = [
      'resolutionModes' => [
        'type' => 'enum',
        'class' => 'ResolutionModeEnum'
      ]
    ];
    $this->assertEquals($expected, $table->getAutoViewVars());
  }

  /**
   * Test label field validation.
   *
   * @return void
   */
  public function testValidationLabel() {
    $this->assertFieldMaxLength('label', 80);
    $this->assertFieldNotEmpty('label');
  }

  /**
   * Test matchgrid_id field validation.
   *
   * @return void
   */
  public function testValidationMatchgridId() {
    $this->assertFieldInteger('matchgrid_id');
    $this->assertFieldNotEmpty('matchgrid_id');
  }

  /**
   * Test resolution_mode field validation.
   *
   * @return void
   */
  public function testValidationResolutionMode() {
    $list = [
      ResolutionModeEnum::External,
      ResolutionModeEnum::Interactive
    ];
    $this->assertFieldInList('resolution_mode', $list);
    $this->assertFieldNotEmpty('resolution_mode');
  }
}