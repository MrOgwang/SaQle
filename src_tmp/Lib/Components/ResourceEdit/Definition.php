<?php
namespace SaQle\Lib\Components\ResourceEdit;

use SaQle\Core\Components\Abstracts\AbstractDefinition;
use SaQle\Routing\Resources\ResourceRouteUtils;
use SaQle\Auth\Context\ActorContext;
use SaQle\Core\Registries\ModelRegistry;
use SaQle\Admin\{
     Platform,
     Admin
};
use SaQle\Core\Ui\Forms\FormContext;

final class Definition extends AbstractDefinition {

     use ResourceRouteUtils;

     protected function initialize(array $props = []) : void {

         parent::initialize($props);

         $model = request()->route->model_class;
         $model_name = ModelRegistry::get_long_model_name($model);

         $resource = ActorContext::is_platform() ? Platform::resources()->get($model) : Admin::resources()->get($model);
         $form_name = $resource->create()->get_attribute("form", "default_form");
         $bind = $model_name.":".$form_name;

         $this->context()->props()->set('model', $model);
         $this->context()->props()->set('resource', $this->resource($model));
         $this->context()->props()->set('bind', $bind);
     }

}