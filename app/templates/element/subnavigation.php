<?php
/*
 * COmanage Match Subnavigation Tabs Element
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
 * @since         COmanage Match v1.1.0
 * @license       Apache License, Version 2.0 (http://www.apache.org/licenses/LICENSE-2.0)
 */
  use Cake\View\Helper;
  
  $linkFilter = [];
  $curId = NULL;
  $curController = $this->request->getParam('controller');
  $curAction = $this->request->getParam('action');
  
  if(!empty($vv_primary_link) && !empty($this->request->getQuery($vv_primary_link))) {
    // This will work for most top-level index views
    $curId = $this->request->getQuery($vv_primary_link);
    $linkFilter = [$vv_primary_link => $curId];
  } elseif (!empty($vv_obj)) {
    // This will work for most top-level edit views
    $curId = $vv_obj->id;
    // XXX This is brittle. If we extend the subnav more generally, support this better from the controller.
    if ($curController == 'Rules' && $curAction == 'edit') {
      $linkFilter = ['rule_id' => $vv_obj->id];
    } elseif ($curController == 'AttributeMaps' && $curAction == 'edit') {
      $linkFilter = ['attribute_map_id' => $vv_obj->id];
    } else {
      if(!empty($vv_primary_link) && !empty($vv_primary_link_obj->id)) {
        $curId = $vv_primary_link_obj->id;
        $linkFilter = [$vv_primary_link => $vv_primary_link_obj->id];
      } 
    }
  }
?>
  
<!-- Top-Level Subnavigation Tabs -->
<nav id="cm-<?= $name ?>-subnav-tabs" class="cm-subnav-tabs">
  <ul class="nav nav-tabs">
    
    <?php if ($name == 'rule'): ?>
      <!-- Rule Subnavigation -->
      <li class="nav-item">
        <?php
          $linkClass = ($active == 'properties') ? 'nav-link active' : 'nav-link';
          print $this->Html->link(
            __('match.ti.properties'),
            [ 'controller' => 'rules',
              'action' => 'edit',
              $curId
            ],
            ['class' => $linkClass]
          );
        ?>
      </li>
      <li class="nav-item">
        <?php
          $linkClass = ($active == 'attributes') ? 'nav-link active' : 'nav-link';
          print $this->Html->link(
            __('match.ct.RuleAttributes', 2),
            [ 'controller' => 'rule_attributes',
              'action' => 'index',
              '?' => $linkFilter
            ],
            ['class' => $linkClass]
          );
        ?>
      </li>
    <?php endif; ?>
  
    <?php if ($name == 'attribute_map'): ?>
      <!-- Attribute Maps Subnavigation -->
      <li class="nav-item">
        <?php
          $linkClass = ($active == 'properties') ? 'nav-link active' : 'nav-link';
          print $this->Html->link(
            __('match.ti.properties'),
            [ 'controller' => 'attribute_maps',
              'action' => 'edit',
              $curId
            ],
            ['class' => $linkClass]
          );
        ?>
      </li>
      <li class="nav-item">
        <?php
          $linkClass = ($active == 'mappings') ? 'nav-link active' : 'nav-link';
          print $this->Html->link(
            __('match.ct.AttributeMappings', 2),
            [ 'controller' => 'attribute_mappings',
              'action' => 'index',
              '?' => $linkFilter
            ],
            ['class' => $linkClass]
          );
        ?>
      </li>
    <?php endif; ?>
    
  </ul>
</nav>