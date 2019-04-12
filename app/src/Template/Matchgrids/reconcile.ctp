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
?>

<div class="titleNavContainer">
  <div class="pageTitle">
    <h1><?= __('match.op.reconcile'); ?></h1>
  </div>
</div>

<table>
  <tr>
    <th><?= __('match.fd.referenceid'); ?></th>
    <th><?= __('match.ct.attributes', [99]); ?></th>
    <th><?= __('match.fd.action'); ?></th>
  </tr>
  <?php foreach($vv_candidates as $c): ?>
  <tr>
    <td>
      <?= (!empty($c['referenceid']) ? $c['referenceid'] : __('match.op.new')); ?>
    </td>
    <td>
      <ul>
      <?php
        foreach($c as $k => $v) {
          print "<li><b>" . $k . "</b>: " . $v . "</li>";
        }
      ?>
      </ul>
    </td>
    <td>
      <?=
        $this->Form->postLink(__('match.op.reconcile.assign'),
                              ['action' => 'reconcile',
                               $vv_cur_mg->id],
                              ['data' => [
                                'rowid' => $vv_request['id'],
                                // Default value needs to be the literal string "new" and not a localized text string
                                'referenceid' => (!empty($c['referenceid']) ? $c['referenceid'] : 'new')
                               ],
                               'confirm' => 'Are you sure?', // XXX better text
                               'class'   => 'linkbutton']);
      ?>
    </td>
  </tr>
<?php endforeach; // $vv_candidates ?>
</table>
