<?php
/*
 * COmanage Match Breadcrumbs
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

if($this->request->getRequestTarget(false) != '/') {
  // Don't bother rendering breadcrumbs if we're already at the top page

  $action = $this->template;
  // $this->name = Models
  $modelsName = $this->name;
  // $tablename = models
  $tableName = \Cake\Utility\Inflector::tableize($this->name);
  
  $this->Breadcrumbs->setTemplates([
    'wrapper' => '{{content}}',
    'item' => '<a href="{{url}}"{{innerAttrs}}>{{title}}</a>{{separator}}',
    'itemWithoutLink' => '<span{{innerAttrs}}>{{title}}</span>{{separator}}',
    'separator' => '<span{{innerAttrs}}>{{separator}}</span>'
  ]);

  $this->Breadcrumbs->prepend(
    __('match.meta.match'),
    ['controller'   => 'matchgrids',
     'action'       => 'select']
  );
  
  if(!empty($vv_cur_mg) 
     && ($modelsName != 'Matchgrids' || $action != 'manage')) {
    // Link to matchgrid if set
    $this->Breadcrumbs->add(
      $vv_cur_mg->table_name,
      ['controller'   => 'matchgrids',
       'action'       => 'manage',
       $vv_cur_mg->id ]
    );
  }
  
  if($action != 'index'
     && ($modelsName != 'Matchgrids' && $action != 'pending')) {
    // Default parent is index, to which we might need to append the Primary Link ID
    
    $target = [
      'controller' => $tableName,
      'action'     => 'index'
    ];
    
    if(!empty($vv_primary_link) && !empty($vv_primary_link_id)) {
      $target[$vv_primary_link] = $vv_primary_link_id;
    }
    
    $this->Breadcrumbs->add(
      __('match.ct.'.$tableName, [99]),
      $target
    );
  }
  
  if(!empty($vv_title)) {
    $this->Breadcrumbs->add(
      $vv_title
    );
  }
  
  print $this->Breadcrumbs->render(
    [],
    ['separator' => ' &gt; ']
  );
}