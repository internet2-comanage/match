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
 * @link          http://www.internet2.edu/comanage COmanage Project
 * @package       match
 * @since         COmanage Match v1.0.0
 * @license       Apache License, Version 2.0 (http://www.apache.org/licenses/LICENSE-2.0)
 */

declare(strict_types = 1);

namespace App\View\Helper;

use \Cake\Utility\Inflector;
use \Cake\View\Helper;

class FieldHelper extends Helper {
  public $helpers = ['Form'];
  
  // Is this read-only or read-write?
  protected $editable = true;
  
  // Our current modelname
  protected $modelName = null;
  
  /**
   * Emit a form control.
   *
   * @since  COmanage Match v1.0.0
   * @param  string  $fieldName Form field
   * @param  array   $options   FormHelper control options
   * @param  boolean $required  True if this attribute is required
   * @param  string  $labelText Label text (fieldName language key used by default)
   * @param  string  $default   Default value for field
   * @return string  HTML for control
   */
  
  public function control(string $fieldName,
                          array  $options=[],
                          bool   $required=true,
                          string $labelText=null) {
    $coptions = $options;
    $coptions['label'] = false;
    
    $label = null;
    $desc = null;
    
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
    
    return '<li>
      <div class="field-name">
        <div class="field-title">
          ' . ($this->editable 
               ? $this->Form->label($fieldName, $label)
               : $label) 
          . ($required ? ' <span class="required">*</span>' : '') . '
        </div>
        ' . ($desc ? '<span class="field-desc">' . $desc . '</span>' : "") .'
      </div>
      <div class="field-info">
        ' . $this->Form->control($fieldName, $coptions) . '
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
        ' . $this->Form->submit($label) . '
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
   * @param  String $modelName Model name for form
   * @param  String $action    Current action
   * @param  String $editable  True if controls are read/write, false for read only
   * @return String
   */
  
  public function startControlSet($modelName, $action, $editable=true) {
    $this->editable = $editable;
    $this->modelName = $modelName;
    
    return '<ul id="' . $action . '_' . $modelName . '" class="fields form-list">' . "\n";
  }
}