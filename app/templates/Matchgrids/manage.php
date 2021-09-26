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
?>
<div class="titleNavContainer">
  <div class="pageTitle">
    <h1><?= $vv_title; ?></h1>
  </div>
</div>

<section class="inner-content">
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

  <!-- Matchgrid Configuration -->
  <?php
  // Determining whether to render the configuration block is a bit tricky,
  // basically we have to see if the user has any appropriate permission.
  // This will generally be all-or-nothing, but that could change over time.

  $renderConfig = false;

  if(!empty($vv_cur_mg)) {
    // Matchgrid specific models

    $models = [
      'matchgrid_settings' => 'settings',
      'api_users'          => 'vpn_key',
      'attributes'         => 'edit',
      'attribute_groups'   => 'storage',
      'attribute_maps'     => 'swap_horiz',
      'rules'              => 'assignment',
      'systems_of_record'  => 'gavel',
    ];

    // We'll get most users simply by checking for build permission
    $renderConfig = $vv_permissions['build'];

    if(!$renderConfig) {
      foreach(array_keys($models) as $m) {
        if(isset($vv_menu_permissions[$m]) && $vv_menu_permissions[$m]===true) {
          $renderConfig = true;
          break;
        }
      }
    }
  }
  ?>
  <?php if($renderConfig): ?>
    <h2><?= __('match.ti.matchgrid.config'); ?></h2>
    <ul id="matchgrid-config-menu">
      <?php
      foreach($models as $model => $icon) {
        if($vv_menu_permissions[$model]) {
          print '<li>';

          $linkContent = '<em class="material-icons" aria-hidden="true">' . $icon . '</em><span class="menu-title">'
            . __('match.ct.'.\Cake\Utility\Inflector::camelize($model), [99])
            . '</span>';

          print $this->Html->link(
            $linkContent,
            ['plugin'       => null,
              'controller'   => $model,
              'action'       => 'index',
              '?' => ['matchgrid_id' => $vv_cur_mg->id]
            ],
            ['escape' => false]
          );

          print '</li>';
        }
      }

      if($vv_permissions['build']) {
        print '<li>';

        $linkContent = '<em class="material-icons" aria-hidden="true">build</em><span class="menu-title">'
          . __('match.op.build')
          . '</span>';

        print $this->Html->link(
          $linkContent,
          ['controller' => 'Matchgrids',
            'action' => 'build',
            $vv_cur_mg->id],
          ['escape' => false,'confirm' => __('match.op.build.confirm')]
        );
        print '</li>';
      }
      ?>
    </ul>
  <?php endif; // $renderConfig ?>
</section>
