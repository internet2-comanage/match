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
  
// This view does not support read-only
if($action == 'add' || $action == 'edit') {
  print $this->Field->control('name');
  
  print $this->Field->control('description', [], false);
  
  print $this->Field->control('api_name');
  
  print $this->Field->control('index_display', [], false);
  
  print $this->Field->control('alphanumeric', [], false);
  print $this->Field->control('case_sensitive', [], false);
// CO-1762
//  print $this->Field->control('invalidates', [], false);
  print $this->Field->control('null_equivalents', [], false);
  
  print $this->Field->control('search_distance', [], false);
  print $this->Field->control('search_exact', [], false);
  print $this->Field->control('search_substr_from', [], false);
  print $this->Field->control('search_substr_for', [], false);

  print $this->Field->control('attribute_map_id', ['empty' => true], false);

  print $this->Field->control('attribute_group_id', ['empty' => true], false);
}
