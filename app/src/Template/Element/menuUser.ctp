<?php
/*
 * COmanage Match Secondary Menu Bar
 * Displayed above all pages when logged in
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
?>
<?php if(!empty($vv_user)): ?>
  <div id="user">
    <a href="#" class="topMenu" id="user-panel-toggle" aria-controls="user-panel">
      <span id="user-common-name">
        <?= $vv_user['username']; ?>
      </span>
      <em class="material-icons icon-adjust">person</em>
      <em class="material-icons drop-arrow">arrow_drop_down</em>
    </a>
    <!-- Account Dropdown -->
    <div id="user-panel" aria-expanded="false" style="display: none;">
      <div id="logout-in-panel">
        <?php
          print $this->Html->link(__('match.op.logout') . ' <span class="fa fa-sign-out"></span>',
                                  '/auth/logout/logout.php',
                                  ['escape'     => false,
                                   'class'      => 'mdl-button mdl-js-button mdl-js-ripple-effect']);
        ?>
      </div>
      <div id="user-panel-user-info">
        <em class="material-icons">person</em>
        <div id="user-panel-cn"><?= $vv_user['username']; ?></div>
        <div id="user-panel-id"><?php print $this->Session->read('Auth.User.username'); ?></div>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php if(!isset($noLoginLogout) || !$noLoginLogout) : ?>
  <?php
    if(!$vv_user) {
      print $this->Html->link(__('match.op.login') . ' <span class="fa fa-sign-in"></span>',
                              ['controller' => 'matchgrids',
                               'action'     => 'select',
                               'plugin'     => false],
                              ['escape'     => false, 
                               'id'         => 'login',
                               'class'      => '']);
    }
  ?>
<?php endif; ?>


