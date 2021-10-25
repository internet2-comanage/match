<?php
  /*
   * COmanage Match Subnavigation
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

  // Get the action
  $action = $this->request->getParam('action')
?>
  
<?php if(in_array($action, $subnav['actions'])): ?>
  <nav class="cm-subnav-tabs">
    <ul class="nav nav-tabs">
      <?php foreach($subnav['links'] as $tab): ?>
        <li class="nav-item">
          <?php if(!empty($tab['status'] && $tab['status'] == 'active')): ?>
            <span class="nav-link active">
              <?= $tab['label']; ?>
            </span>
          <?php else: ?>
            <?= $this->Html->link($tab['label'],$tab['link'],['class' => 'nav-link']); ?>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </nav>
<?php endif; ?>