<?php
/**
 * COmanage Match Rule Attributes Table Test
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

use App\Lib\Enum\SearchTypeEnum;
use Cake\ORM\TableRegistry;

/**
 * RuleAttributesTable tests.
 */
class RuleAttributesTableTest extends AbstractTableTestCase {

  public $fixtures = ['app.Matchgrids', 'app.AttributeGroups', 'app.Attributes', 'app.Rules', 'app.RuleAttributes'];

  /**
   * {@inheritdoc}
   */
  public function getTable() {
    return TableRegistry::getTableLocator()->get('rule_attributes');
  }

  /**
   * Test table initialization.
   *
   * @return void
   */
  public function testInitialize() {
    $table = $this->getTable();
    $this->assertInstanceOf('App\Model\Table\RuleAttributesTable', $table);
    $this->assertTrue($table->hasBehavior('Timestamp'));
    $this->assertBelongsTo('App\Model\Table\AttributesTable', 'Attributes');
    $this->assertBelongsTo('App\Model\Table\RulesTable', 'Rules');
  }

  /**
   * Test rule_id field validation.
   *
   * @return void
   */
  public function testValidationRuleId() {
    $this->assertFieldInteger('rule_id');
    $this->assertFieldNotEmpty('rule_id');
  }

  /**
   * Test attribute_id field validation.
   *
   * @return void
   */
  public function testValidationAttributeId() {
    $this->assertFieldInteger('attribute_id');
    $this->assertFieldNotEmpty('attribute_id');
  }

  /**
   * Test search_type field validation.
   *
   * @return void
   */
  public function testValidationSearchType() {
    $list = [
      SearchTypeEnum::Distance,
      SearchTypeEnum::Exact,
      SearchTypeEnum::Skip,
      SearchTypeEnum::Substring
    ];
    $this->assertFieldInList('search_type', $list);
    $this->assertFieldNotEmpty('search_type');
  }
}