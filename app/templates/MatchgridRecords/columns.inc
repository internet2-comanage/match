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
 * @link          https://www.internet2.edu/comanage COmanage Project
 * @package       match
 * @since         COmanage Match v1.0.0
 * @license       Apache License, Version 2.0 (http://www.apache.org/licenses/LICENSE-2.0)
 */

// We need to add matchgrid ID to all links (since ID is unique only within a matchgrid)
// eg: matchgrid-records/edit/48?matchgrid_id=3
$forcePrimaryLink = true;

// Turn on the search/filter box for this index view
$enableSearch = true;

// Note we don't need to do any special filtering, since MatchgridRecordsController will
// force the model's table only to the one associated with the matchgrid
$indexColumns = [
  'id' => [
    'type'       => 'link',
    'sortable'   => true
  ],
  'sor' => [
    'type'       => 'echo',
    'sortable'   => true
  ],
  'sorid' => [
    'type'       => 'echo',
    'sortable'   => true
  ],
  'referenceid' => [
    'type'       => 'button',
    'button'     => [
      'text'       => 'fieldVal',
      'attrs'      => ['class' => 'btn link referenceid nospin'],
      'popover'    => 'fieldVal',
    ],
    'truncate'   => 8,
    'sortable'   => true
  ]
];

// Add any configured attributes to the display set
foreach($attributes as $attr) {
  if($attr->index_display === true) {
    $indexColumns[$attr->name] = [
      'label'      => $attr->name,
      'type'       => 'echo',
      'searchType' => 'text',
      'sortable'   => true
    ];
  }
}

$indexActions = [
  [
    'controller'  => 'matchgrid_history_records',
    'action'      => 'index',
    'query'       => function ($mgid, $e) {
                        return [
                          'matchgrid_id'  => $mgid,
                          'sor'           => $e->sor,
                          'sorid'         => $e->sorid
                        ];
                      },
    'icon'        => 'history',
    'label'       =>  __('match.op.history')
  ]
];
