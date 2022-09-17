<?php
/**
 * COmanage Match Matchgrid History Records Index Columns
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

// We need to add matchgrid ID to all links (since ID is unique only within a matchgrid)
// eg: matchgrid-records/edit/48?matchgrid_id=3
//$forcePrimaryLink = true;

// Turn on the search/filter box for this index view
$enableSearch = true;

$indexColumns = [
  'id' => [
    'type'      => 'link',
    'sortable'  => true
  ],
  'sor' => [
    'type'      => 'echo',
    'sortable'  => true
  ],
  'sorid' => [
    'type'      => 'echo',
    'sortable'  => true
  ],
  'action' => [
    'type'      => 'echo',
    'sortable'  => true
  ],
  'comment' => [
    'type'      => 'echo',
    'sortable'  => false
  ],
  'created' => [
    'type'      => 'echo',
    'sortable'  => true
  ]
];

// When adding a Matchgrid History Record we need to know which sor/sorid it is for.
// We need both, if one is missing we reject adding.
$addLinkFilter = function (array $currentLink, $request) {
  $ret = $currentLink;
  $ret['?']['sor'] = $request->getQuery('sor');
  $ret['?']['sorid'] = $request->getQuery('sorid');

  if(empty($ret['?']['sor']) || empty($ret['?']['sorid'])) {
    return false;
  }

  return $ret;
};