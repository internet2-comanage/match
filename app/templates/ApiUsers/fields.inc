<?php
/**
 * COmanage Match API Users Fields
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
$def = "";

if(!empty($vv_cur_mg->table_name)) {
  // This prefix requirement is enforced in ApiUsersTable
  $def = $vv_cur_mg->table_name . ".";
}

// This view does not support read-only
if($action == 'add' || $action == 'edit') {
  $fields[] = ['fieldName' => 'username', 'options' => ['default' => $def]];
  $fields[] = ['fieldName' => 'password'];
  if(isset($vv_cur_mg)) {
    // Don't require a system of record ID if we're not in a matchgrid context
    $fields[] = ['fieldName' => 'system_of_record_id', 'options' => ['empty' => true], 'required' => false];
  }
}
