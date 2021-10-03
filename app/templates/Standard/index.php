<?php
/**
 * COmanage Standard Index Template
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
 * @link          https://www.internet2.edu/comanage COmanage Project
 * @package       match
 * @since         COmanage Match v1.0.0
 * @license       Apache License, Version 2.0 (http://www.apache.org/licenses/LICENSE-2.0)
 */

/**
 * THIS FILE IS MASTERED IN THE COMMON REPOSITORY.
 */

declare(strict_types = 1);

use \Cake\Utility\Inflector;
use \App\Lib\Enum\StatusEnum;

// $this->name = Models
$modelsName = $this->name;
// $tablefk = model_id
$tableFK = Inflector::singularize($vv_tablename) . "_id";

// Do we have records for this index? This will be set to true during render if we do.
// Otherwise, we'll print out a "no records" message.
$recordsExist = false;

// Our default link actions, in order of preference, unless the column config overrides it
$linkActions = ['edit', 'view'];

// Read the index configuration ($indexColumns) for this model
include(TEMPLATES . $modelsName . "/columns.inc");

// $linkFilter is used for models that belong to a specific parent model (eg: co_id)
$linkFilter = [];

if(!empty($vv_primary_link) && !empty($this->request->getQuery($vv_primary_link))) {
  $linkFilter = ['?' => [$vv_primary_link => $this->request->getQuery($vv_primary_link)]];
}

function _column_key($modelsName, $c, $tz=null) {
  if(strpos($c, "_id", strlen($c)-3)) {
    // Key is of the form field_id, use .ct label instead
    $k = Inflector::camelize(Inflector::pluralize(substr($c, 0, strlen($c)-3)));
    
    return __('match.ct.'.$k, [1]);
  }
  
  // Look for a model specific key first
  $label = __('match.fd.'.$modelsName.'.'.$c);
  
  if($label != 'match.fd.'.$modelsName.'.'.$c) {
    return $label;
  }
  
  if($tz) {
    // If there is a timezone aware label, use that
    $label = __('match.fd.'.$c.'.tz', [$tz]);
    
    if($label != 'match.fd.'.$c.'.tz') {
      return $label;
    }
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
        <?= $this->Html->link(__('match.op.add.a', __('match.ct.'.$vv_modelname, [1])),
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
      <?= $b; ?>
    </div>
  <?php endforeach; // $indexBanners ?>
<?php endif; // $indexBanners ?>

<?php if(!empty($banners)): ?>
  <?php foreach($banners as $b): ?>
    <div class="co-info-topbox">
      <em class="material-icons">info</em>
      <?= $b; ?>
    </div>
  <?php endforeach; // $banners ?>
<?php endif; // $banners ?>

<!-- Search block -->
<?php if(!empty($enableSearch)): ?>
  <?= $this->element('search'); ?>
<?php endif; // $enableSearch ?>

<!-- Index table -->
<div class="table-container">
  <table id="<?= $vv_tablename . '-table'; ?>">
    <tr>
      <?php foreach($indexColumns as $col => $cfg): ?>
      <th><?php
        $label = !empty($cfg['label']) ? $cfg['label'] : _column_key($modelsName, $col, $vv_tz);
        
        if(isset($cfg['sortable']) && $cfg['sortable']) {
          if(is_string($cfg['sortable'])) {
            print $this->Paginator->sort($cfg['sortable'], $label);
          } else {
            print $this->Paginator->sort($col, $label);
          }
        } else {
          print $label;
        }
      ?></th>
      <?php endforeach; ?>
      <th><?= __('match.fd.action'); ?></th>
    </tr>
  <?php foreach(${$vv_tablename} as $entity): ?>
    <?php
      // Normally links just require the entity ID, but sometimes we need to
      // explicitly add the linkFilter
      $linkArgs = [$entity->id];
      
      if(isset($forcePrimaryLink) && $forcePrimaryLink) {
        $linkArgs = array_merge_recursive($linkArgs, $linkFilter);
      }
    ?>
    <tr>
      <?php foreach($indexColumns as $col => $cfg): ?>
      <td>
        <?php
          switch($cfg['type']) {
            case 'boolean':
              if(!empty($entity->$col) && $entity->$col) {
                print __('match.en.'.$cfg['class'].'.1');
              } else {
                print __('match.en.'.$cfg['class'].'.0');
              }
              break;
            case 'datetime':
              // XXX dates can also be rendered as eg $entity->created->format(DATE_RFC850);
              print $this->Time->nice($entity->$col, $vv_tz);
              break;
            case 'enum':
              if($entity->$col) {
                print __('match.en.'.$cfg['class'].'.'.$entity->$col);
              }
              break;
            case 'fk':
              // Assuming $col is of the form foo_id, look to see if the corresponding
              // AutoViewVar $foos is set, and if so render the lookup value instead
              $f = null;
              if(preg_match('/^(.*?)_id$/', $col, $f)) {
                $avv = Inflector::variable(Inflector::pluralize($f[1]));
                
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
            case 'button':
              if(!empty($entity->$col)) {
                $buttonAttrs = [];
                $buttonText = $entity->$col;
                if(!empty($cfg['button']['attrs'])) {
                  $buttonAttrs = $cfg['button']['attrs'];
                }
                $buttonAttrs['type'] = 'button';
                if(!empty($cfg['button']['text']) && $cfg['button']['text'] != 'fieldVal') {
                  $buttonText = $cfg['button']['text'];
                }
                if(!empty($cfg['truncate']) && is_int($cfg['truncate'])) {
                  // We check for $truncate + 1 because there's no point trimming
                  // the last character if we're just going to replace it with ...
                  $buttonText = (strlen($buttonText) > $cfg['truncate'] + 1) ? substr($buttonText,0,$cfg['truncate']).'...' : $buttonText;
                }
                if(!empty($cfg['button']['popover'])) {
                  if($cfg['button']['popover'] == 'fieldVal') {
                    $buttonAttrs['data-content'] = $entity->$col;
                  } else {
                    $buttonAttrs['data-content'] = $cfg['button']['popover'];  
                  }
                  $label = !empty($cfg['label']) ? $cfg['label'] : _column_key($modelsName, $col, $vv_tz);
                  $buttonAttrs['title'] = $label;  
                  $buttonAttrs['data-toggle'] = 'popover';
                  $buttonAttrs['data-container'] = 'body';
                  $buttonAttrs['data-placement'] = 'top';
                  $buttonAttrs['data-animation'] = 'false';
                }
                print $this->Form->button($buttonText, $buttonAttrs);
              }
              break;
            case 'link':
            case 'echo':
            default:
              // By default our label is the column value, but it might be overridden
              $label = $entity->$col;
              
              if(!empty($cfg['model']) && !empty($cfg['field'])) {
                $m = $cfg['model'];
                $f = $cfg['field'];

                if(!empty($entity->$m->$f)) {
                  $label = $entity->$m->$f;
                }
              }

              $linked = false;

              if($cfg['type'] == 'link') {
                foreach($linkActions as $a) {
                  // Does this user have permission for this action?
                  if($vv_permissions[$a]) {
                      print $this->Html->link($label, ['action' => $a, $entity->id]);  
                    $linked = true;
                    break 2;
                  }
                }
              }

              if(!$linked) {
                // Just echo the value
                print $label;
              }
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
              array_merge_recursive(['action' => 'edit'], $linkArgs),
              ['class' => 'editbutton']
            );
          }

          if(isset($vv_permissions['duplicate']) && $vv_permissions['duplicate']) {
            print $this->Html->link(
              __('match.op.duplicate'),
              array_merge_recursive(['action' => 'duplicate'], $linkArgs),
              ['class' => 'copybutton']
            );
          }

          if($vv_permissions['delete']) {
            // XXX this is throwing CSRF error even though delete button on edit-record page is working?
            //     probably because this is using Form helper, but we're outside of a form?
            print $this->Form->postLink(
              __('match.op.delete'),
              array_merge_recursive(['action' => 'delete'], $linkArgs),
              // XXX should be configurable which field we put in, maybe displayField?
              ['confirm' => __('match.op.delete.confirm', [$entity->id]),
               'class'   => 'deletebutton nospin']
            );
          }

          if(!empty($indexActions)) {
            // Insert additional actions as per the .inc file

            if(!isset($entity->status) || $entity->status == StatusEnum::Active) {
              foreach($indexActions as $a) {
                if($vv_permissions[ $a['action'] ]) {
                  // If we have a .confirm text, use postLink instead

                  $confirmKey = 'match.op.'.$a['action'].'.confirm';
                  $confirmTxt = __($confirmKey);

                  if($confirmTxt != $confirmKey) {
                    // We found the localized string

                    print $this->Form->postLink(
                      __('match.op.' . $a['action']),
                      array_merge_recursive(['action' => $a['action']], $linkArgs),
                      // XXX should be configurable which field we put in, maybe displayField?
                      ['confirm' => __($confirmKey, [$entity->id]),
                       'class'   => $a['class'] . ' nospin']
                    );
                  } elseif(!empty($a['controller'])) {
                    // We're linking into a related controller
                    print $this->Html->link(
                      __('match.ct.' . Inflector::camelize(Inflector::pluralize($a['controller'])), [99]),
                      ['controller' => $a['controller'],
                       'action'     => $a['action'],
                       '?' => [ $tableFK => $entity->id] ],
                      ['class' => $a['class']]
                    );
                  } else {
                    print $this->Html->link(
                      __('match.op.' . $a['action']),
                      array_merge_recursive(['action' => $a['action']], $linkArgs),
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
    <?php $recordsExist = true; ?>
  <?php endforeach; // $$vv_tablename ?>
  <?php if(!$recordsExist): ?>
    <tr><td colspan="<?= count($indexColumns); ?>"><?= __('match.in.records.none') ?></td></tr>
  <?php endif; ?>
  </table>
</div>

<?php
  print $this->element("pagination");