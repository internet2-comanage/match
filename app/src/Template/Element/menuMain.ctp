<?php
/*
 * COmanage Match Main Menu Bar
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

// XXX we're using the same cookie as registry to determine collapsing of the menu, 
//     we should probably have our own cookie (note other cookies already use "match" prefix)
?>
XXX PLACEHOLDER BECAUSE<br />
MENU DOESNT ALIGN
<ul id="main-menu" class="metismenu">
  <?php
    if(!empty($vv_cur_mg)) {
      // Matchgrid specific models
      
      $models = [
        'attributes' => 'edit',
        'attribute_groups' => 'storage',
        'rules' => 'assignment',
        'systems_of_record' => 'gavel',
      ];
      
      foreach($models as $model => $icon) {
        if($vv_menu_permissions[$model]) {
          print '<li class="configMenu">';

          $linkContent = '<em class="material-icons" aria-hidden="true">' . $icon . '</em><span class="menuTitle">'
            . __('match.ct.'.$model, [99])
            . '</span><span class="mdl-ripple"></span>';
          
          print $this->Html->link(
            $linkContent,
            ['plugin'       => null,
             'controller'   => $model,
             'action'       => 'index',
             'matchgrid_id' => $vv_cur_mg->id],
            ['class' => 'mdl-js-ripple-effect',
             'escape' => false]
          );
          
          print "</li>";
        }
      }
    } else {
      // Only render platform level configuration when not in the context of a matchgrid
      
      // Matchgrids
      if($vv_menu_permissions['matchgrids']) {
        print '<li class="configMenu">';

        $linkContent = '<em class="material-icons" aria-hidden="true">grid_on</em><span class="menuTitle">'
          . __('match.ct.matchgrids', [99])
          . '</span><span class="mdl-ripple"></span>';
        
        print $this->Html->link(
          $linkContent,
          ['plugin'     => null,
           'controller' => 'matchgrids',
           'action'     => 'index'],
          ['class' => 'mdl-js-ripple-effect',
           'escape' => false]
        );
        
        print "</li>";
      }
      
      // Permissions
      if($vv_menu_permissions['permissions']) {
        print '<li class="configMenu">';

        $linkContent = '<em class="material-icons" aria-hidden="true">lock</em><span class="menuTitle">'
          . __('match.ct.permissions', [99])
          . '</span><span class="mdl-ripple"></span>';
        
        print $this->Html->link(
          $linkContent,
          ['plugin'     => null,
           'controller' => 'permissions',
           'action'     => 'index'],
          ['class' => 'mdl-js-ripple-effect',
           'escape' => false]
        );
        
        print "</li>";      
      }
    }
  ?>
</ul>
