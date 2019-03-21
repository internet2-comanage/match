<?php
/**
 * COmanage Match Permissions Table Test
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

use App\Lib\Enum\PermissionEnum;
use Cake\ORM\TableRegistry;

/**
 * PermissionsTable tests.
 */
class PermissionsTableTest extends AbstractTableTestCase {

  public $fixtures = ['app.Matchgrids', 'app.Permissions'];

  /**
   * {@inheritdoc}
   */
  public function getTable() {
    return TableRegistry::getTableLocator()->get('Permissions');
  }

  /**
   * Test table initialization.
   *
   * @return void
   */
  public function testInitialize() {
    $table = $this->getTable();
    $this->assertInstanceOf('App\Model\Table\PermissionsTable', $table);
    $this->assertTrue($table->hasBehavior('Timestamp'));
    $this->assertBelongsTo('App\Model\Table\MatchgridsTable', 'Matchgrids');
    $this->assertEquals('username', $table->getDisplayField());
    $expected = [
      'matchgrids' => [
        'type' => 'select',
        'model' => 'Matchgrids',
        'find' => 'activeMatchgrids'
      ],
      'permissions' => [
        'type' => 'enum',
        'class' => 'PermissionEnum'
      ]
    ];
    $this->assertEquals($expected, $table->getAutoViewVars());
  }

  /**
   * Test username field validation.
   *
   * @return void
   */
  public function testValidationUsername() {
    $this->assertFieldMaxLength('username', 128);
    $this->assertFieldNotEmpty('username');
  }

  /**
   * Test matchgrid_id field validation.
   *
   * @return void
   */
  public function testValidationMatchgridId() {
    $this->assertFieldInteger('matchgrid_id');
    $this->assertFieldAllowEmpty('matchgrid_id');
  }

  /**
   * Test permission field validation.
   *
   * @return void
   */
  public function testValidationPermission() {
    $list = [
      PermissionEnum::MatchgridAdmin,
      PermissionEnum::PlatformAdmin,
      PermissionEnum::ReconciliationManager,
      PermissionEnum::ReconciliationSupport,
      PermissionEnum::None
    ];
    $this->assertFieldInList('permission', $list);
    $this->assertFieldNotEmpty('permission');
  }

  // TODO test public function testFindForUser() {}
}