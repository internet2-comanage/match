<?php
/**
 * COmanage Match Attributes Table Test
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

namespace App\Test\TestCase\Model\Table;

use Cake\ORM\TableRegistry;

/**
 * AttributesTable tests.
 */
class AttributesTableTest extends AbstractTableTestCase {

  public $fixtures = ['app.Matchgrids', 'app.AttributeGroups', 'app.Attributes'];

  /**
   * {@inheritdoc}
   */
  public function getTable() {
    return TableRegistry::getTableLocator()->get('Attributes');
  }

  /**
   * Test table initialization.
   *
   * @return void
   */
  public function testInitialize() {
    $table = $this->getTable();
    $this->assertInstanceOf('App\Model\Table\AttributesTable', $table);

    $this->assertTrue($table->hasBehavior('Timestamp'));

    $this->assertBelongsTo('App\Model\Table\AttributeGroupsTable', 'AttributeGroups');
    $this->assertBelongsTo('App\Model\Table\MatchgridsTable', 'Matchgrids');
    $this->assertHasMany('App\Model\Table\RuleAttributesTable', 'RuleAttributes');
    $this->assertTrue($table->getAssociation('RuleAttributes')->getDependent());

    $this->assertEquals('name', $table->getDisplayField());

    $this->assertEquals('matchgrid_id', $table->getPrimaryLink());
    $this->assertTrue($table->requiresMatchgrid());

    $expected = ['attributeGroups' => [
      'type' => 'select',
      'model' => 'AttributeGroups',
      'find' => 'filterPrimaryLink'
    ]];
    $this->assertEquals($expected, $table->getAutoViewVars());
  }

  /**
   * Test name field validation.
   *
   * @return void
   */
  public function testValidationName() {
    $this->assertFieldMaxLength('name', 128);
    $this->assertFieldNotEmpty('name'); // TODO username or name ?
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
   * Test description field validation.
   *
   * @return void
   */
  public function testValidationDescription() {
    $this->assertFieldMaxLength('description', 128);
    $this->assertFieldAllowEmpty('description');
  }

  /**
   * Test api_name field validation.
   *
   * @return void
   */
  public function testValidationApiName() {
    $this->assertFieldMaxLength('api_name', 128);
    $this->assertFieldNotEmpty('api_name');
  }

  /**
   * Test attribute_group_id field validation.
   *
   * @return void
   */
  public function testValidationAttributeGroupId() {
    $this->assertFieldInteger('attribute_group_id');
    $this->assertFieldAllowEmpty('attribute_group_id');
  }

  /**
   * Test alphanumeric field validation.
   *
   * @return void
   */
  public function testValidationAlphanumeric() {
    $this->assertFieldBoolean('alphanumeric');
    $this->assertFieldNotEmpty('alphanumeric');
  }

  /**
   * Test case_sensitive field validation.
   *
   * @return void
   */
  public function testValidationCaseSensitive() {
    $this->assertFieldBoolean('case_sensitive');
    $this->assertFieldNotEmpty('case_sensitive');
  }

  /**
   * Test invalidates field validation.
   *
   * @return void
   */
  public function testValidationInvalidates() {
    $this->assertFieldBoolean('invalidates');
    $this->assertFieldNotEmpty('invalidates');
  }

  /**
   * Test null_equivalents field validation.
   *
   * @return void
   */
  public function testValidationNullEquivalents() {
    $this->assertFieldBoolean('null_equivalents');
    $this->assertFieldNotEmpty('null_equivalents');
  }

  /**
   * Test required field validation.
   *
   * @return void
   */
  public function testValidationRequired() {
    $this->assertFieldBoolean('required');
    $this->assertFieldNotEmpty('required');
  }

  /**
   * Test search_distance field validation.
   *
   * @return void
   */
  public function testValidationSearchDistance() {
    $this->assertFieldRange('search_distance', 1, 9);
    $this->assertFieldAllowEmpty('search_distance');
  }

  /**
   * Test search_exact field validation.
   *
   * @return void
   */
  public function testValidationSearchExact() {
    $this->assertFieldBoolean('search_exact');
    $this->assertFieldNotEmpty('search_exact');
  }

  /**
   * Test search_substr_from field validation.
   *
   * @return void
   */
  public function testValidationSearchSubstrFrom() {
    $this->assertFieldRange('search_substr_from', 0, 128);
    $this->assertFieldAllowEmpty('search_substr_from');
  }
}
