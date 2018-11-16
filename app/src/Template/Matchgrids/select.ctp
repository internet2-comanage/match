<?php
/**
 * COmanage Matchgrid Select Page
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

use \App\Lib\Enum\PermissionEnum;
?>

<h1><?= $vv_title; ?></h1>

<?php if(count($vv_matchgrids) == 0): ?>
<div class="co-info-topbox">
  <em class="material-icons">info</em>
  <?= __('match.in.matchgrids.none'); ?>
</div>
<?php else: // vv_matchgrids ?>
<div id="fpCoList" class="co-grid co-grid-with-header mdl-shadow--2dp">
  <div class="mdl-grid co-grid-header">
    <div class="mdl-cell mdl-cell--6-col"><?= __('match.ct.matchgrids', [1]) ?></div>
    <div class="mdl-cell mdl-cell--6-col"><?= __('match.fd.action') ?></div>
  </div>
  <?php foreach($vv_matchgrids as $id => $name): ?>
  <?php
    if(empty($vv_menu_permissions['gridroles'][$id])
       && !$vv_menu_permissions['matchgrids']) {
      continue;
    }
  ?>
  <div class="mdl-grid co-row spin">
    <div class="mdl-cell mdl-cell--6-col collab-name">
      <?= filter_var($name, FILTER_SANITIZE_SPECIAL_CHARS); ?>
    </div>
    <div class="mdl-cell mdl-cell--6-col collab-desc">
      <?php
        // Can manage this matchgrid?
        if((isset($vv_menu_permissions['gridroles'][$id][PermissionEnum::MatchgridAdmin])
            && $vv_menu_permissions['gridroles'][$id][PermissionEnum::MatchgridAdmin])
           // Proxy for platform admin
           || $vv_menu_permissions['matchgrids']) {
          print $this->Html->link(__('match.op.manage'),
                                  ['controller' => 'Matchgrids',
                                   'action'     => 'manage',
                                   $id],
                                  ['class' => 'configurebutton']);
        }
        
        // Can reconcile this matchgrid?
        if((isset($vv_menu_permissions['gridroles'][$id][PermissionEnum::ReconciliationManager])
            && $vv_menu_permissions['gridroles'][$id][PermissionEnum::ReconciliationManager])
           // Proxy for platform admin
           || $vv_menu_permissions['matchgrids']) {
          print $this->Html->link(__('match.op.reconcile'),
                                  ['controller' => 'Matchgrids',
                                   'action'     => 'pending',
                                   $id],
                                  ['class' => 'reconcilebutton']);
        }
      ?>
    </div>
  </div>
  <?php endforeach; // vv_matchgrids ?>
</div>
<?php endif; // vv_matchgrids ?>
