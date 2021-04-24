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
    $canAttr[$i][2] = !empty($canAttr[$i][1][0]) && count(array_unique($canAttr[$i][1])) === 1 ? 1 : 0;

  }
?>

<div class="titleNavContainer">
  <div class="pageTitle">
    <h1><?= __('match.op.reconcile'); ?></h1>
  </div>
</div>


<table id="reconcile-table" class="side-by-side">
  <tbody>
    <tr>
      <td class="empty"></td>
      <th class="strong-header" colspan="<?= count($vv_candidates); ?>">
        <h2><?= __('match.fd.referenceid', [99]); ?></h2>
      </th>
    </tr>
    <tr>
      <td class="empty"></td>
      <?php foreach($vv_candidates as $c): ?>
        <th class="reference-ids">
          <?= 
            (!empty($c['referenceid']) 
            ? '<a href="#" title="' . $c['referenceid'] . '">' . substr($c['referenceid'],0,10) . '</a>' . (strlen($c['referenceid']) > 10 ? '...' : '') 
            : __('match.op.new')); ?>
        </th>
      <?php endforeach; ?>
    </tr>
    <tr>
      <th class="strong-header"><h2><?= __('match.ct.Attributes', [99]); ?></h2></th>
      <?php foreach($vv_candidates as $c): ?>
        <th>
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
              'class'   => 'linkbutton']);
          ?>
        </th>
      <?php endforeach; ?>
    </tr>

    <?php for($i = 0; $i < count($canAttr); $i++): ?>
      <?php $matchClass = $canAttr[$i][2] ? ' class="match"' : ''; ?>
      <tr<?= $matchClass ?>>
        <td class="attr-title"><?= $canAttr[$i][0] ?></td>
        <?php foreach($canAttr[$i][1] as $key => $val): ?>
          <td><?= $val; ?></td>
        <?php endforeach; ?>
      </tr>
    <?php endfor; ?>
  </tbody>
</table>