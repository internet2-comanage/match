<?php
/**
 * COmanage Match Standard Controller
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

namespace App\Controller;

use InvalidArgumentException;

class StandardController extends AppController {
  /**
   * Handle an add action for a Standard object.
   *
   * @since  COmanage Match v1.0.0
   */
  
  public function add() {
    // $this->name = Models (ie: from ModelsTable)
    $modelsName = $this->name;
    // $tableName = models
    $tableName = $this->$modelsName->getTable();
    
    if($this->request->is('post')) {
      // Try to save
      $obj = $this->$modelsName->newEntity($this->request->getData());
      
      // This throws \Cake\ORM\Exception\RolledbackTransactionException if aborted
      // in afterSave
      if($this->$modelsName->save($obj)) {
        $this->Flash->success(__('match.rs.saved'));
        
        return $this->generateRedirect();
      }
      
      $this->Flash->error(__('match.er.save', [$modelsName]));
      
      // Pass $obj as context so the view can render validation errors
      $this->set('vv_obj', $obj);
    } else {
      // Create an empty entity for FormHelper
      
      $this->set('vv_obj', $this->$modelsName->newEntity());
    }
    
    // PrimaryLinkTrait
    $this->getPrimaryLink();
    
    // AutoViewVarsTrait
    $this->populateAutoViewVars();
    
    // Default title is add new object
    $this->set('vv_title', __('match.op.add.a', __('match.ct.'.$tableName, [1])));

    // Let the view render
    $this->render('/Standard/add-edit-view');
  }
  
  /**
   * Handle a delete action for a Standard object.
   *
   * @since  COmanage Match v1.0.0
   * @param  Integer $id Object ID
   */
  
  public function delete($id) {
    // $this->name = Models (ie: from ModelsTable)
    $modelsName = $this->name;
    
    // Allow a delete via a POST or DELETE
    $this->request->allowMethod(['post', 'delete']);
    
    // Make sure the requested object exists
    try {
      $obj = $this->$modelsName->findById($id)->firstOrFail();
      
      if($this->$modelsName->delete($obj)) {
        // Use the display field to generate the flash message
        
        $field = $this->$modelsName->getDisplayField();
        
        if(!empty($obj->$field)) {
          $this->Flash->success(__('match.rs.deleted.a', [$obj->$field]));
        } else {
          $this->Flash->success(__('match.rs.deleted'));
        }
      } else {
        // It's hard to get a specific failure reason to render...
        $this->Flash->error(__('match.er.delete'));
      }
    }
    catch(\Exception $e) {
      // findById throws Cake\Datasource\Exception\RecordNotFoundException
      
      $this->Flash->error($e->getMessage());
    }
    
    // Always return to index since there is no delete view
    return $this->generateRedirect();
  }
  
  /**
   * Handle an edit action for a Standard object.
   *
   * @since  COmanage Match v1.0.0
   * @param  Integer $id Object ID
   */
  
  public function edit($id) {
    // $this->name = Models (ie: from ModelsTable)
    $modelsName = $this->name;
    // $tableName = models
    $tableName = $this->$modelsName->getTable();
    
    $query = $this->$modelsName->findById($id);
    
    // AssociationTrait
    if(method_exists($this->$modelsName, "getEditContains")) {
      $query = $query->contain($this->$modelsName->getEditContains());
    }
    
    try {
      // Pull the current record
      $obj = $query->firstOrFail();
      
      if($this->request->is(['post', 'put'])) {
        // This is an update request
        $opts = [];
        
        // AssociationTrait
        if(method_exists($this->$modelsName, "getPatchAssociated")) {
          $opts['associated'] = $this->$modelsName->getPatchAssociated();
        }
        
        // Attempt the update the record
        $this->$modelsName->patchEntity($obj, $this->request->getData(), $opts); 
        
        // This throws \Cake\ORM\Exception\RolledbackTransactionException if aborted
        // in afterSave
        if($this->$modelsName->save($obj)) {
          $this->Flash->success(__('match.rs.saved'));
          
          return $this->generateRedirect(); 
        }
        
        $this->Flash->error(__('match.er.save', [$modelsName]));
      }
    }
    catch(\Exception $e) {
      // findById throws Cake\Datasource\Exception\RecordNotFoundException
      
      $this->Flash->error($e->getMessage());
      return $this->generateRedirect();
    }
    
    $this->set('vv_obj', $obj);
    
    // PrimaryLinkTrait
    $this->getPrimaryLink();
    
    // AutoViewVarsTrait
    $this->populateAutoViewVars($obj);
    
    // Default view title is edit object display field
    $field = $this->$modelsName->getDisplayField();
    
    if(!empty($obj->$field)) {
      $this->set('vv_title', __('match.op.edit.a', $obj->$field));
    } else {
      $this->set('vv_title', __('match.op.edit.a', __('match.ct.'.$tableName, [1])));
    }
    
    // Let the view render
    $this->render('/Standard/add-edit-view');
  }
  
  /**
   * Generate a redirect for a Standard Object operation.
   *
   * @since  COmanage Match v1.0.0
   * @return \Cake\Http\Response
   */
  
  public function generateRedirect() {
    $redirect = ['action' => 'index'];
    
    $link = $this->getPrimaryLink(true);
    
    if(!empty($link)) {
      $redirect[ $link['linkattr'] ] = $link['linkvalue'];
    }
    
    return $this->redirect($redirect);
  }
  
  /**
   * Obtain information about the Standard Object's Primary Link, if set.
   * The $vv_primary_link view variable is also set.
   *
   * @since  COmanage Match v1.0.0
   * @param  boolean $lookup If true, get the value of the primary link, not just the attribute
   * @return array           Array holding the primary link attribute, and optionally its value
   * @throws \RuntimeException
   */
  
  protected function getPrimaryLink(bool $lookup=false) {
    // $this->name = Models
    $modelsName = $this->name;
    // $modelName = Model
    $modelName = \Cake\Utility\Inflector::singularize($this->name);
    
    $ret = [];
    
    // PrimaryLinkTrait
    if(method_exists($this->$modelsName, "getPrimaryLink")
       && $this->$modelsName->getPrimaryLink()) {
      $ret['linkattr'] = $this->$modelsName->getPrimaryLink();
      $this->set('vv_primary_link', $ret['linkattr']);
      
      if($lookup) {
        // Try to find a value
        if($this->request->getQuery($ret['linkattr'])) {
          $ret['linkvalue'] = $this->request->getQuery($ret['linkattr']);
        } elseif($this->request->getData($ret['linkattr'])) {
          $ret['linkvalue'] = $this->request->getData($ret['linkattr']);
        } elseif($this->request->getData($modelName . "." . $ret['linkattr'])) {
          $ret['linkvalue'] = $this->request->getData($modelName . "." . $ret['linkattr']);
        } else {
          if(!$this->$modelsName->allowEmptyPrimaryLink()) {
            throw new \RuntimeException(__('match.er.primary_link', [ $ret['linkattr'] ]));
          }
        }
      }
    }
    
    return $ret;
  }
  
  /**
   * Generate an index for a set of Standard Objects.
   *
   * @since  COmanage Match v1.0.0
   */

  public function index() {
    // $this->name = Models
    $modelsName = $this->name;
    // $tableName = models
    $tableName = $this->$modelsName->getTable();

    $query = null;
    
    // PrimaryLinkTrait
    $link = $this->getPrimaryLink();
    
    // AutoViewVarsTrait
    $this->populateAutoViewVars();
    
    if(!empty($link['linkattr'])) {
      // If a link attribute is defined but no value is provided, then query
      // where the link attribute is NULL
      $query = $this->$modelsName->find()->where([$link['linkattr'].' IS' => $this->request->getQuery($link['linkattr'])]);
    } else {
      $query = $this->$modelsName->find();
    }

    $this->set($tableName, $this->Paginator->paginate($query, $this->paginate));
    
    // Default index view title is model name
    $this->set('vv_title', __('match.ct.'.$tableName, [99]));
    
    // Let the view render
    $this->render('/Standard/index');
  }
  
  /**
   * Populate any auto view variables, as requested via AutoViewVarsTrait.
   *
   * @since  COmanage Match v1.0.0
   * @param  object $obj Current object (eg: from edit), if set
   */

  protected function populateAutoViewVars(object $obj=null) {
    // $this->name = Models
    $modelsName = $this->name;
    
    // Populate certain view vars (eg: selects) automatically.
    
    // AutoViewVarsTrait
    if(method_exists($this->$modelsName, "getAutoViewVars")
       && $this->$modelsName->getAutoViewVars()) {
      foreach($this->$modelsName->getAutoViewVars() as $vvar => $avv) {
        switch($avv['type']) {
          case 'enum':
            // We just want the localized text strings for the defined constants
            $class = '\\App\\Lib\\Enum\\'.$avv['class'];
            $this->set($vvar, $class::getLocalizedConsts());
            break;
          // "auxiliary" and "select" do basically the same thing, but the former
          // returns the full object and the latter just returns a hash suitable
          // for a select
          case 'auxiliary':
          case 'select':
            // We assume $modelName has a direct relationship to $avv['model']
            $avvmodel = $avv['model'];
            $this->loadModel($avvmodel);
            
            if($avv['type'] == 'auxiliary') {
              $query = $this->$avvmodel->find();
            } else {
              $query = $this->$avvmodel->find('list');
            }
            
            if(!empty($avv['find'])) {
              if($avv['find'] == 'filterPrimaryLink') {
                // We're filtering the requested model, not our current model.
                // See if the requested key is available, and if so run the find.
                
                $linkFilter = $this->$modelsName->getPrimaryLink();
                
                if($linkFilter) {
                  // Try to find the $linkFilter value
                  $v = null;
                  
                  // We might have been passed an object with the current value
                  if($obj && !empty($obj->$linkFilter)) {
                    $v = $obj->$linkFilter;
                  } elseif(!empty($this->request->getQuery($linkFilter))) {
                    $v = $this->request->getQuery($linkFilter);
                  }
// XXX also need to check getData()?
                  
                  if($v) {
                    $query = $query->find($avv['find'], [$linkFilter => $v]);
                  }
                }
              } else {
                // Use the specified finder, if configured
                $query = $query->find($avv['find']);
              }
            }
            
            $this->set($vvar, $query->toArray());
            break;
          default:
            throw new \LogicException('Unknonwn Auto View Var Type {0}', [$avv['type']]);
            break;
        }
      }
    }    
  }

// XXX still need to generalize this
/*
  public function view($id = null) {
    $matchgrid = $this->Matchgrids->findById($id)->firstOrFail();
    $this->set(compact('matchgrid'));
  }*/
}