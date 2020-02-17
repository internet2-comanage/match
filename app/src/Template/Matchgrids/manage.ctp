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

<!-- Matchgrid Management Menu -->
<section class="inner-content">
  <ul id="matchgrid-management">
    <?php if($vv_permissions['build']): ?>
    <li>
      <em class="material-icons" aria-hidden="true">build</em>
      <?= $this->Html->link(__('match.op.build'),
                            ['controller' => 'Matchgrids',
                             'action' => 'build',
                             $vv_cur_mg->id],
                            ['confirm' => __('match.op.build.confirm')]);
      ?>
    </li>
    <?php endif; // $vv_permissions['build'] ?>
    <?php if($vv_permissions['display']): ?>
    <li>
      <em class="material-icons" aria-hidden="true">list</em>
      <?= $this->Html->link(__('match.op.display'),
                            ['controller' => 'MatchgridRecords',
                             'action' => 'index',
                             'matchgrid_id' => $vv_cur_mg->id]);
      ?>
    </li>
  <?php endif; // $vv_permissions['display'] ?>
    <?php if($vv_permissions['reconcile']): ?>
    <li>
      <em class="material-icons" aria-hidden="true">check_circle</em>
      <?= $this->Html->link(__('match.op.reconcile'),
                            ['controller' => 'Matchgrids',
                             'action' => 'pending',
                             $vv_cur_mg->id]);
      ?>
    </li>
    <?php endif; // $vv_permissions['reconcile'] ?>
  </ul>
</section>
