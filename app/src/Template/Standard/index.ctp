<?php
/**
 * COmanage Standard Index Template, shared between Match and Registry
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
 * @package       common
 * @since         COmanage Common v1.0.0
 * @license       Apache License, Version 2.0 (http://www.apache.org/licenses/LICENSE-2.0)
 */

/**
 * THIS FILE IS MASTERED IN THE COMMON REPOSITORY.
 */

declare(strict_types = 1);

use \App\Lib\Enum\StatusEnum;

// Which product are we?
$product = __('product.code');

// $this->name = Models
$modelsName = $this->name;
// $tablename = models
$tableName = \Cake\Utility\Inflector::tableize(\Cake\Utility\Inflector::singularize($this->name));
if($this->name == 'SystemsOfRecord') {
  // There's something wacky going on with Inflector::singularize, returning 'S' instead of
  // 'SystemOfRecord'. (The internal cache appears to be getting corrupt somehow, but it's
  // not clear how.) As a simple but inelegant workaround, we fix the table name here.
  $tableName = 'systems_of_record';
}
// $tablefk = model_id
$tableFK = \Cake\Utility\Inflector::singularize($tableName) . "_id";

// Our default link action is edit, unless the model config overrides it
$primaryAction = 'edit';

// Read the index configuration ($indexColumns) for this model
include(APP . "Template/" . $modelsName . "/columns.inc");

// $linkFilter is used for models that belong to a specific parent model (eg: co_id)
$linkFilter = [];

if(!empty($vv_primary_link) && !empty($this->request->getQuery($vv_primary_link))) {
  $linkFilter = [$vv_primary_link => $this->request->getQuery($vv_primary_link)];
}

function _column_key($modelsName, $c, $tz=null) {
  $product = __('product.code');
  
  if(strpos($c, "_id", strlen($c)-3)) {
    // Key is of the form field_id, use .ct label instead
    $k = \Cake\Utility\Inflector::pluralize(substr($c, 0, strlen($c)-3));
    
    return __($product.'.ct.'.$k, [1]);
  }
  
  // Look for a model specific key first
  $label = __($product.'.fd.'.$modelsName.'.'.$c);
  
  if($label != $product.'.fd.'.$modelsName.'.'.$c) {
    return $label;
  }
  
  if($tz) {
    // If there is a timezone aware label, use that
    $label = __($product.'.fd.'.$c.'.tz', [$tz]);
    
    if($label != $product.'.fd.'.$c.'.tz') {
      return $label;
    }
  }
  
  // Otherwise look for the general key
  return __($product.'.fd.'.$c);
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
      <?php
        if(!empty($topLinks)) {
          foreach($topLinks as $t) {
            if($vv_permissions[ $t['link']['action'] ]) {
              print '<li>' .
                $this->Html->link(
                  $t['label'],
                  array_merge($linkFilter, $t['link']),
                  ['class' => $t['class']]
                ) . '
              </li>';
            }
          }
        }
      ?>
    </ul>
  <?php endif; ?>
</div>
<?php if(!empty($indexBanners)): ?>
  <?php foreach($indexBanners as $b): ?>
    <div class="co-info-topbox">
      <em class="material-icons">info</em>
      <?php print $b; ?>
    </div>
  <?php endforeach; // $indexBanners ?>
<?php endif; // $indexBanners ?>

<?php if(!empty($banners)): ?>
  <?php foreach($banners as $b): ?>
    <div class="co-info-topbox">
      <em class="material-icons">info</em>
      <?php print $b; ?>
    </div>
  <?php endforeach; // $banners ?>
<?php endif; // $banners ?>

<div class="table-container">
  <table id="<?= $tableName . '-table'; ?>">
    <tr>
      <?php foreach($indexColumns as $col => $cfg): ?>
      <th><?php
        $label = !empty($cfg['label']) ? $cfg['label'] : _column_key($modelsName, $col, $vv_tz);
        
        if(isset($cfg['sortable']) && $cfg['sortable']) {
          print $this->Paginator->sort($col, $label);
        } else {
          print $label;
        }
      ?></th>
      <?php endforeach; ?>
      <th><?= __($product.'.fd.action'); ?></th>
    </tr>
  <?php foreach(${$tableName} as $entity): ?>
    <tr>
      <?php foreach($indexColumns as $col => $cfg): ?>
      <td>
        <?php
          switch($cfg['type']) {
            case 'boolean':
              if(!empty($entity->$col) && $entity->$col) {
                print __($product.'.en.'.$cfg['class'].'.1');
              } else {
                print __($product.'.en.'.$cfg['class'].'.0');
              }
              break;
            case 'datetime':
              // XXX dates can also be rendered as eg $entity->created->format(DATE_RFC850);
              print $this->Time->nice($entity->$col, $vv_tz);
              break;
            case 'enum':
              if($entity->$col) {
                print __($product.'.en.'.$cfg['class'].'.'.$entity->$col);
              }
              break;
            case 'fk':
              // Assuming $col is of the form foo_id, look to see if the corresponding
              // AutoViewVar $foos is set, and if so render the lookup value instead
              $f = null;
              if(preg_match('/^(.*?)_id$/', $col, $f)) {
                $avv = \Cake\Utility\Inflector::variable(\Cake\Utility\Inflector::pluralize($f[1]));
                
                if(!empty(${$avv}[$entity->$col])) {
                  // We found the viewvar (eg: $foos), and it has a corresponding value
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
          }
        ?>
      </td>
      <?php endforeach; // $indexColumns ?>
      <td>
        <?php
          if($vv_permissions['edit']) {
            print $this->Html->link(
              __($product.'.op.edit'),
              ['action' => 'edit', $entity->id],
              ['class' => 'editbutton']
            );
          }

          if($vv_permissions['delete']) {
            // XXX this is throwing CSRF error even though delete button on edit-record page is working?
            //     probably because this is using Form helper, but we're outside of a form?
            print $this->Form->postLink(
              __($product.'.op.delete'),
              ['action' => 'delete', $entity->id],
              // XXX should be configurable which field we put in, maybe displayField?
              ['confirm' => __($product.'.op.delete.confirm', [$entity->id]),
               'class'   => 'deletebutton']
            );
          }

          if(!empty($indexActions)) {
            // Insert additional actions as per the .inc file

            if(!isset($entity->status) || $entity->status == StatusEnum::Active) {
              foreach($indexActions as $a) {
                if($vv_permissions[ $a['action'] ]) {
                  // If we have a .confirm text, use postLink instead

                  $confirmKey = $product.'.op.'.$a['action'].'.confirm';
                  $confirmTxt = __($confirmKey);

                  if($confirmTxt != $confirmKey) {
                    // We found the localized string

                    print $this->Form->postLink(
                      __($product.'.op.' . $a['action']),
                      ['action' => $a['action'], $entity->id],
                      // XXX should be configurable which field we put in, maybe displayField?
                      ['confirm' => __($confirmKey, [$entity->id]),
                       'class'   => $a['class']]
                    );
                  } elseif(!empty($a['controller'])) {
                    // We're linking into a related controller
                    print $this->Html->link(
                      __('match.ct.' . $a['controller'], [99]),
                      ['controller' => $a['controller'],
                       'action'     => $a['action'],
                       $tableFK => $entity->id],
                      ['class' => $a['class']]
                    );
                  } else {
                    print $this->Html->link(
                      __($product.'.op.' . $a['action']),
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

<?php
  print $this->element("pagination");