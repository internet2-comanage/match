<?php
/**
 * COmanage Match Matchgrid Manage Template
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
  
// $flashArgs pass banner messages to the flash element container
$flashArgs = [];
if(!empty($indexBanners)) {
  $flashArgs['vv_index_banners'] = $indexBanners;
}
if(!empty($banners)) {
  $flashArgs['vv_banners'] = $banners;
}
?>
<div class="pageTitleContainer">
  <div class="pageTitle">
    <h1><?= $vv_title; ?></h1>
  </div>

  <?php 
    // topLinks menu dropdown / button listing
    $action_args = array();
    $action_args['vv_attr_mdl'] = "IndexTopLinks";    
    $action_args['vv_actions'][] = array(
      'order' => $this->Menu->getMenuOrder('Add'),
      'icon' => $this->Menu->getMenuIcon('History'),
      'url' => $this->Url->build([
        'controller' => 'MatchgridHistoryRecords',
        'action' => 'index',
        '?' => ['matchgrid_id' => $vv_cur_mg->id]
      ]),
      'label' =>  __('match.ct.MatchgridHistoryRecords',2)
    );
  
    // Output the topLinks
    if(!empty($action_args['vv_actions'])) {
      print '<div id="topLinks" class="field-actions">';
      print $this->element('menuAction', $action_args);
      print '</div>';
    }
  ?>  
</div>

<section class="inner-content">
  <?php if(!empty($vv_cur_mg->description)): ?>
    <p class="matchgrid-description">
      <?= $vv_cur_mg->description; ?>
    </p>
  <?php endif; ?>
  
  <?= $this->element('flash', $flashArgs); ?>
  
  <!-- Matchgrid Management -->
  <div id="matchgrid-management" class="call-to-action-blocks">
    <div class="call-to-action">
      <?= $this->Html->link('<em class="material-icons" aria-hidden="true">list</em>' . __('match.op.display.records'),
                            ['controller' => 'MatchgridRecords',
                              'action' => 'index',
                              '?' => ['matchgrid_id' => $vv_cur_mg->id]
                            ],
                            ['escape' => false, 'class' => 'btn btn-default']);
      ?>
      <div class="call-to-action-text"><?= __('match.in.matchgrid.display'); ?></div>
    </div>
    <div class="call-to-action">
      <?= $this->Html->link('<em class="material-icons" aria-hidden="true">check_circle</em>' . __('match.op.reconcile.requests'),
                            ['controller' => 'Matchgrids',
                              'action' => 'pending',
                              $vv_cur_mg->id],
                            ['escape' => false, 'class' => 'btn btn-default']);
      ?>
      <div class="call-to-action-text"><?= __('match.in.matchgrid.reconcile'); ?></div>
    </div>
  </div>
</section>
