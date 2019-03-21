<?php
/**
 * COmanage Match Meta Table Test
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

use Cake\ORM\TableRegistry;

/**
 * MetaTable tests.
 */
class MetaTableTest extends AbstractTableTestCase {

  public $fixtures = ['app.Meta'];

  /**
   * {@inheritdoc}
   */
  public function getTable() {
    return TableRegistry::getTableLocator()->get('Meta');
  }

  /**
   * Test field validation.
   *
   * @return void
   */
  public function testValidation() {
    $this->assertFieldMaxLength('upgrade_version', 16);
    $this->assertFieldNotEmpty('upgrade_version');
  }

  // TODO public function testSetUpgradeVersion() {}
}