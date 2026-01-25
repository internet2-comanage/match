<?php
/**
 * COmanage Match Field Helper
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

declare(strict_types = 1);

namespace App\View\Helper;

use \Cake\Utility\Hash;
use \Cake\Utility\Inflector;
use \Cake\View\Helper;

class FieldHelper extends Helper {
  public array $helpers = ['Form', 'Time'];
  
  // Is this read-only or read-write?
  protected $editable = true;
  
  // Our current modelname
  protected $modelName = null;
  
  // The model object, as provided by StandardController
  protected $viewObj = null;
  
  /**
   * Emit a form control.
   *
   * @since  COmanage Match v1.0.0
   * @param  string  $fieldName     Form field
   * @param  array   $options       FormHelper control options
   * @param  boolean $required      True if this attribute is required
   * @param  string  $labelText     Label text (fieldName language key used by default)
   * @param  string  $default       Default value for field
   * @param  array   $childControls HTML for child controls to render within this control
   * @return string  HTML for control
   */
  
  public function control(string  $fieldName,
                          array   $options=[],
                          bool    $required=true,
                          ?string $labelText=null,
                          array   $childControls=[]) {
    $coptions = $options;
    $coptions['label'] = false;
    $isRequired = $required; // We might override this below
    
    $label = null;
    $desc = null;
  
    // Get the field type from the map of fields (e.g. 'boolean', 'string', 'timestamp')
    $fieldMap = $this->getView()->get('vv_field_types');
    
    // $vv_field_types holds the table schema as introspected by Cake.
    // For viewing Matchgrid Records (/match/matchgrid-records/edit/X),
    // $fieldName is the API label, but $labelText is the database column
    // name, so we have to check both locations.
    $fieldType = (!empty($fieldMap[$fieldName]) 
                  ? $fieldMap[$fieldName]
                  : (!empty($fieldMap[$labelText]) ? $fieldMap[$labelText] : ""));
    
    if($labelText) {
      $label = $labelText;
    } else {
      // We autogenerate field labels and descriptions from the field name.
      // Fields of the form foo_id map to the singular form of match.ct.foos.
      // All others map first to match.fd.Model.foo, then to match.fd.foo
      // if no Model specific key is found.
      
      $label = __("match.fd.".$this->modelName.".".$fieldName);
      $f = null;
      
      if($label == "match.fd.".$this->modelName.".".$fieldName) {
        // Model specific label not found, try again
        
        $label = __("match.fd.".$fieldName);
      }
      
      if(preg_match('/^(.*?)_id$/', $fieldName, $f)) {
        $label = __("match.ct.".Inflector::camelize(Inflector::pluralize($f[1])), [1]);
      }
    }
    
    if(!preg_match('/^(.*?)_id$/', $fieldName, $f)) {
      // We try to automagically determine if a description for the field exists by
      // looking for the corresponding .desc language translation.
      $desc = __("match.fd.".$this->modelName.".".$fieldName.".desc");
      
      if($desc == "match.fd.".$this->modelName.".".$fieldName.".desc") {
        $desc = __("match.fd.".$fieldName.".desc");
      }
      
      // If the description is the literal key we just generated, there is no description
      if($desc == "match.fd.".$fieldName.".desc") {
        $desc = null;
      }
    }
    
    $control = '';
    
    if(is_object($this->viewObj->$fieldName)
       && get_class($this->viewObj->$fieldName) == 'Cake\I18n\FrozenTime') {
      // This is a read-only timestamp, use the field to render itself
      $control = $this->viewObj->$fieldName->nice();
      $isRequired = false;
    } elseif(!$this->editable) {
      // Just output the field value.
      $control =  $this->viewObj->$fieldName;
    } else {
      if($fieldType == 'boolean') {
        // A boolean field is a checkbox. Include the label with the field.
        $coptions['label'] = $label;
        $coptions['class'] = 'form-check-input';
      }
      $control = $this->Form->control($fieldName, $coptions);
    }
    
    $children = '';
    
    if(!empty($childControls)) {
      // Embed the child control HTML into the appropriate div
      
      $children = '<ul class="field-children">';
      
      foreach($childControls as $chtml) {
        $children .= $chtml;
      }
      
      $children .= "</ul>";
    }
    
    if(!$this->editable || (isset($options['readonly']) && $options['readonly'])) {
      // Read only attributes can't be required
      $isRequired = false;
    }
    
    return '<li>
      <div class="field-name">
        <div class="field-title">
          ' . ($this->editable && !($fieldType == 'boolean')
               ? $this->Form->label($fieldName, $label)
               : $label) 
          . ($isRequired ? ' <span class="required">*</span>' : '') . '
        </div>
        ' . ($desc ? '<span class="field-desc">' . $desc . '</span>' : "") .'
      </div>
      <div class="field-info">
        ' . $control . '
        ' . $children . '
      </div>
    </li>
    ';
  }
  
  /**
   * Emit a submit control.
   *
   * @since  COmanage Match v1.0.0
   * @param  String  $label Text for submit button
   * @return String
   */
  
  public function submit($label) {
    return '<li class="fields-submit">
      <div class="field-name">
        <span class="required">' . __('match.fd.req') . '</span>
      </div>
      <div class="field-info">
        ' . $this->Form->submit($label, ['class' => 'spin submit-button btn btn-primary']) . '
      </div>
    </li>';
  }
  
  /**
   * End a set of form controls.
   *
   * @since  COmanage Match v1.0.0
   * @return String
   */
  
  public function endControlSet() {
    $this->modelName = null;
    
    return "</ul>\n";
  }
  
  /**
   * Start a set of form controls.
   *
   * @since  COmanage Match v1.0.0
   * @param  object $viewObj   View object as provided by StandardController
   * @param  string $modelName Model name for form
   * @param  string $action    Current action
   * @param  string $editable  True if controls are read/write, false for read only
   * @return string
   */
  
  public function startControlSet($viewObj, $modelName, $action, $editable=true) {
    $this->viewObj = $viewObj;
    $this->editable = $editable;
    $this->modelName = $modelName;
    
    return '<ul id="' . $action . '_' . $modelName . '" class="fields form-list">' . "\n";
  }
}