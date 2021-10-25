<?php
  /*
   * COmanage Match Links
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

<?php if($vv_permissions['add'] || !empty($links)): ?>
  <ul id="topLinks"<?= ($hasSubnav) ? ' class="with-subnav"' : '' ?>>
    <?php if($vv_permissions['add']): ?>
      <li>
        <?= $this->Html->link('<em class="material-icons" aria-hidden="true">add_circle</em> ' .
          __('match.op.add.a', __('match.ct.'.$vv_modelname, [1])),
          array_merge($linkFilter, ['action' => 'add']),
          ['escape' => false, 'class' => 'addbutton']); ?>
      </li>
    <?php endif; ?>
    <?php
      if(!empty($links)) {
        foreach($links as $link) {
          if($vv_permissions[ $link['link']['action'] ]) {
            $linkText = !empty($link['icon']) ?
              '<em class="material-icons" aria-hidden="true">' . $link['icon'] .'</em> ' . $link['label'] : $link['label'];
            print '<li>' .
              $this->Html->link(
                $linkText,
                array_merge($linkFilter, $link['link']),
                ['escape' => false, 'class' => $link['cssClass']]
              ) . '
              </li>';
          }
        }
      }
    ?>
  </ul>
<?php endif; ?>
  