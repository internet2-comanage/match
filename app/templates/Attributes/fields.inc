<?php
/**
 * COmanage Match Attributes Fields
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

$fields = [];

// This view does not support read-only
if($action == 'add' || $action == 'edit') {
  $fields[] = ['fieldName' => 'name'];
  $fields[] = ['fieldName' => 'description', 'required' => false];
  $fields[] = ['fieldName' => 'api_name'];
  $fields[] = ['fieldName' => 'index_display', 'required' => false];
  $fields[] = ['fieldName' => 'alphanumeric', 'required' => false];
  $fields[] = ['fieldName' => 'case_sensitive', 'required' => false];
  $fields[] = ['fieldName' => 'null_equivalents', 'required' => false];
  $fields[] = ['fieldName' => 'search_distance', 'required' => false];
  $fields[] = ['fieldName' => 'search_exact', 'required' => false];
  $fields[] = ['fieldName' => 'search_substr_from', 'required' => false];
  $fields[] = ['fieldName' => 'search_substr_for', 'required' => false];
  $fields[] = ['fieldName' => 'attribute_map_id', 'options' => ['empty' => true], 'required' => false];
  $fields[] = ['fieldName' => 'attribute_group_id', 'options' => ['empty' => true], 'required' => false];
}
