<?php
/**
 * COmanage Match Standard Index Template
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

use \App\Lib\Enum\StatusEnum;

// $this->name = Models
$modelsName = $this->name;
// $tablename = models
$tableName = \Cake\Utility\Inflector::tableize($this->name);

// Our default link action is edit, unless the model config overrides it
$primaryAction = 'edit';

// Read the index configuration ($indexColumns) for this model
include(APP . "Template/" . $modelsName . "/columns.inc");

// $linkFilter is used for models that belong to a specific parent model (eg: matchgrid_id)
$linkFilter = [];

if(!empty($vv_primary_link) && !empty($this->request->getQuery($vv_primary_link))) {
  $linkFilter = [$vv_primary_link => $this->request->getQuery($vv_primary_link)];
}

function _column_key($modelsName, $c) {
  if(strpos($c, "_id", strlen($c)-3)) {
    // Key is of the form field_id, use .ct label instead
    $k = \Cake\Utility\Inflector::pluralize(substr($c, 0, strlen($c)-3));
    
    return __('match.ct.'.$k, [1]);
  }
  
  // Look for a model specific key first
  $label = __('match.fd.'.$modelsName.'.'.$c);
  
  if($label != 'match.fd.'.$modelsName.'.'.$c) {
    return $label;
  }
  
  // Otherwise look for the general key
  return __('match.fd.'.$c);
}
?>
<div class="titleNavContainer">
  <div class="pageTitle">
    <h1><?= $vv_title; ?></h1>
  </div>
  
  <?php if($vv_permissions['add']): ?>
    <ul id="topLinks">
      <li>
        <?= $this->Html->link(__('match.op.add.a', __('match.ct.'.$tableName, [1])),
          array_merge($linkFilter, ['action' => 'add']),
          ['class' => 'addbutton']); ?>
      </li>
    </ul>
  <?php endif; ?>
</div>
<?php
  if(!empty($banners)) {
    foreach($banners as $b): ?>
      <div class="co-info-topbox">
        <em class="material-icons">info</em>
        <?php print $b; ?>
      </div>
    <?php endforeach; // $banners
  }
?>
<div class="table-container">
  <table id="<?= $tableName . '-table'; ?>">
    <tr>
      <?php foreach($indexColumns as $col => $cfg): ?>
      <th><?= _column_key($modelsName, $col); ?></th>
      <?php endforeach; ?>
      <th><?= __('match.fd.action'); ?></th>
    </tr>
  <?php foreach($$tableName as $entity): ?>
    <tr>
      <?php foreach($indexColumns as $col => $cfg): ?>
      <td>
        <?php
          switch($cfg['type']) {
            case 'enum':
              print __('match.en.'.$cfg['class'].'.'.$entity->$col);
              break;
            case 'fk':
              // Assuming $col is of the form foo_id, look to see if the corresponding
              // AutoViewVar $foos is set, and if so render the lookup value instead
              $f = null;
              if(preg_match('/^(.*?)_id$/', $col, $f)) {
                $avv = \Cake\Utility\Inflector::variable(\Cake\Utility\Inflector::pluralize($f[1]));
                
                if(!empty(${$avv}[$entity->$col])) {
                  // We found the viewar (eg: $foos), and it has a corresponding value
                  // (eg: $foos[3]), so render it
                  print ${$avv}[$entity->$col];  // XXX filter_var?
                } else {
                  // No match, just render the value
                  print $entity->$col;
                }
              } else {
                // Just print the value
                print $entity->$col;
              }
              break;
            case 'link':
              print $this->Html->link($entity->$col, ['action' => $primaryAction, $entity->id]);
              break;
            case 'echo':
            default:
              // Just echo the value
              print $entity->$col;
              break;
  // XXX dates can be rendered as eg $entity->created->format(DATE_RFC850);
          }
        ?>
      </td>
      <?php endforeach; // $indexColumns ?>
      <td>
        <?php
          if($vv_permissions['edit']) {
            print $this->Html->link(
              __('match.op.edit'),
              ['action' => 'edit', $entity->id],
              ['class' => 'editbutton']
            );
          }

          if($vv_permissions['delete']) {
            print $this->Form->postLink(
              __('match.op.delete'),
              ['action' => 'delete', $entity->id],
  // XXX should be configurable which field we put in, maybe displayField?
              ['confirm' => __('match.op.delete.confirm', [$entity->id]),
               'class'   => 'deletebutton']
            );
          }

          if(!empty($indexActions)) {
            // Insert additional actions as per the .inc file

            if(isset($entity->status) && $entity->status == StatusEnum::Active) {
              foreach($indexActions as $a) {
                if($vv_permissions[ $a['action'] ]) {
                  // If we have a .confirm text, use postLink instead

                  $confirmKey = 'match.op.'.$a['action'].'.confirm';
                  $confirmTxt = __($confirmKey);

                  if($confirmTxt != $confirmKey) {
                    // We found the localized string

                    print $this->Form->postLink(
                      __('match.op.' . $a['action']),
                      ['action' => $a['action'], $entity->id],
          // XXX should be configurable which field we put in, maybe displayField?
                      ['confirm' => __($confirmKey, [$entity->id]),
                       'class'   => $a['class']]
                    );
                  } else {
                    print $this->Html->link(
                      __('match.op.' . $a['action']),
                      ['action' => $a['action'], $entity->id],
                      ['class' => $a['class']]
                    );
                  }
                }
              }
            }
          }
        ?>
      </td>
    </tr>
  <?php endforeach; // $$tablename ?>
  </table>
</div>