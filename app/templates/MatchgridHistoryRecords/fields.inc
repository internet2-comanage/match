<?php
/**
 * COmanage Match Matchgrid History Records Fields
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
 * @link          https://www.internet2.edu/comanage COmanage Project
 * @package       match
 * @since         COmanage Match v1.1.0
 * @license       Apache License, Version 2.0 (http://www.apache.org/licenses/LICENSE-2.0)
 */

?>
<?php
// Unlike most Match views, this one supports read only (but not edit)
  
$fields = [];  

if($action == 'add') {
  
  // Define hidden fields
  $hidden = [
    'action'            => \App\Lib\Enum\MatchgridActionEnum::CommentAdded,
    'actor_identifier'  => $vv_user['username'],
    'remote_ip'         => $this->request->getEnv('REMOTE_ADDR')
  ];

  // Define interactive fields
  $fields[] = ['fieldName' => 'sor', 'options' => ['readonly' => true, 'value' => $this->request->getQuery('sor')]];
  $fields[] = ['fieldName' => 'sorid', 'options' => ['readonly' => true, 'value' => $this->request->getQuery('sorid')]];
  $fields[] = ['fieldName' => 'comment'];
  
} elseif($action == 'view') {

  // Define fields for display
  $fields[] = ['fieldName' => 'comment'];
  $fields[] = ['fieldName' => 'action'];
  $fields[] = ['fieldName' => 'sor'];
  $fields[] = ['fieldName' => 'sorid'];
  $fields[] = ['fieldName' => 'remote_ip'];
  $fields[] = ['fieldName' => 'actor_identifier'];
  $fields[] = ['fieldName' => 'created'];
  
}