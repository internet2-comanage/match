<?php
/**
 * COmanage Match Matchgrid Reconcile Template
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

  declare(strict_types = 1);

  // extract the attribute field names into a simple array
  $fieldNames = array();
  foreach ($vv_candidates as $candidate) {
    $fieldNames = array_keys($candidate);
    break;
  }

  // remove "referenceid" - it is given special treatment and should not be included in our structure
  array_splice($fieldNames, array_search('referenceid',$fieldNames), 1);

  // build the data for the candidates into a structure for generating the view:
  // attribute field name | attribute values | do the values match?
  $canAttr = array();
  for($i = 0; $i < count($fieldNames); $i++) {

    // put the field name in the first column
    $canAttr[$i][0] = $fieldNames[$i];

    // put all the values for the current attribute into the second column
    $canAttr[$i][1] = array();
    foreach($vv_candidates as $c) {
      foreach($c as $key => $val) {
        if($key == $fieldNames[$i]) {
          $canAttr[$i][1][] = $val;
        }
      }
    }

    // Test for content and equality between the row's attribute values and
    // set the third "match?" column to true (1) if non-empty equality found
    $canAttr[$i][2] = !empty($canAttr[$i][1][0]) && count(array_iunique($canAttr[$i][1])) === 1 ? 1 : 0;

  }

  /* Case-insensitive array_unique function. If generally useful, move it to a common location. */
  function array_iunique($array) {
    $lowercaseArray = array_map('strtolower', $array);
    return array_intersect_key($array, array_unique($lowercaseArray));
  }
?>

<div class="titleNavContainer">
  <div class="pageTitle">
    <h1><?= __('match.op.reconcile.requests'); ?></h1>
  </div>
</div>

<div id="reconcile-table-container" class="table-container">
  <table id="reconcile-table" class="side-by-side">
    <thead>
      <tr>
        <td class="empty"></td>
        <?php $i = 0; // note that we'll skip the first, "new" record. ?>
        <?php foreach($vv_candidates as $c): ?>
          <th class="col-names" scope="col">
            <?= !empty($c['referenceid']) ? __('match.fd.suggestion.a',[$i]) : __('match.fd.new_record'); ?>
            <?php $i++; ?>
          </th>
        <?php endforeach; ?>
      </tr>
    </thead>
    <tbody>
      <!-- Reference IDs -->
      <tr>
        <th class="attr-title" scope="row">
          <?= __('match.fd.referenceid', [99]); ?>
        </th>
        <?php foreach($vv_candidates as $c): ?>
          <td class="reference-ids">
            <?= !empty($c['referenceid']) ? $c['referenceid'] : __('match.op.new'); ?>
          </td>
        <?php endforeach; ?>
      </tr>
      <!-- Actions -->
      <tr>
        <th class="attr-title" scope="row">
          <?= __('match.fd.action'); ?>
        </th>
        <?php foreach($vv_candidates as $c): ?>
          <td class="reconcile-actions">
            <?=
              $this->Form->postLink(__('match.op.reconcile.' . (!empty($c['referenceid']) ? 'assign' : 'generate')),
                ['action' => 'reconcile',
                  $vv_cur_mg->id],
                ['data' => [
                  'rowid' => $vv_request['id'],
                  // Default value needs to be the literal string "new" and not a localized text string
                  'referenceid' => (!empty($c['referenceid']) ? $c['referenceid'] : 'new')
                ],
                  'confirm' => __('match.op.assign.confirm'),
                  'class'   => 'btn btn-primary nospin']);
            ?>
          </td>
        <?php endforeach; ?>
      </tr>
      <!-- All other attributes -->
      <?php for($i = 0; $i < count($canAttr); $i++): ?>
        <?php $matchClass = $canAttr[$i][2] ? ' class="match"' : ''; ?>
        <tr<?= $matchClass ?>>
          <th class="attr-title" scope="row"><?= $canAttr[$i][0] ?></th>
          <?php foreach($canAttr[$i][1] as $key => $val): ?>
            <td>
              <?php if($canAttr[$i][0] == 'id'): ?>
                <?= $this->Html->link(
                  $val, 
                  ['controller' => 'matchgrid-records', 
                   'action' => 'edit', 
                   $val, 
                   '?' => ['matchgrid_id' => $vv_cur_mg->id]]); ?>
              <?php else: ?>
                <?= $val; ?>
              <?php endif; ?>
            </td>
          <?php endforeach; ?>
        </tr>
      <?php endfor; ?>
    </tbody>
  </table>
</div>