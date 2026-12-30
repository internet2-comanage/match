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


$fields = [
  'name',
  'description' => [
    'required' => false
  ],
  'api_name',
  'index_display' => [
    'required' => false
  ],
  'ordr' => [
    'required' => false
  ],
  'alphanumeric' => [
    'required' => false
  ],
  'case_sensitive' => [
    'required' => false
  ],
  'null_equivalents' => [
    'required' => false
  ],
  'search_distance' => [
    'required' => false
  ],
  'search_exact' => [
    'required' => false
  ],
  'search_substr_from' => [
    'required' => false
  ],
  'search_substr_for' => [
    'required' => false
  ],
  'attribute_map_id' => [
    'empty' => true, 
    'required' => false
  ],
  'attribute_group_id' => [
    'empty' => true, 
    'required' => false
  ]
];
  