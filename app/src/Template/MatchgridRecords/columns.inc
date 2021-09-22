<?php
/**
 * COmanage Match Matchgrid Records Index Columns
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

// We need to add matchgrid ID to all links (since ID is unique only within a matchgrid)
// eg: matchgrid-records/edit/48?matchgrid_id=3
$forcePrimaryLink = true;
  
// Turn on the search/filter box for this index view  
// If $enableSearch is true, search input labels will be 'label' unless overridden by 'searchLabel'.
// If $enableSearch is true, a specific field can be excluded from the search by adding 'searchSkip' => true.
$enableSearch = true;

// Note we don't need to do any special filtering, since MatchgridRecordsController will
// force the model's table only to the one associated with the matchgrid
$indexColumns = [
  'id' => [
    'label'      => __('match.fd.id'),
    'type'       => 'echo',
    'searchSkip'  => true
  ],
  'sor' => [
    'label'         => __('match.fd.sor.abbr'),
    'type'          => 'echo',
    'searchType'    => 'select',
    'searchLabel'   => __('match.fd.sor'),
    'searchEmpty'   => __('match.fd.all'),
    'searchOptions' => $sor
  ],
  'sorid' => [
    'label'      => __('match.fd.sorid.abbr'),
    'type'       => 'echo',
    'searchType' => 'text',
    'searchLabel'   => __('match.fd.sorid')
  ],
  'referenceid' => [
    'label'       => __('match.fd.referenceid'),
    'type'        => 'echo',
    'searchType'  => 'text'
  ]
];

// Add any configured attributes to the display set
foreach($attributes as $attr) {
  if($attr->index_display === true) {
    $indexColumns[$attr->name] = [
      'label' => $attr->name,
      'type' => 'echo',
      'searchType'  => 'text'
    ];
  }
}