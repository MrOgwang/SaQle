<?php

namespace SaQle\Core\Components;

use SaQle\Core\Components\Config\{
     DependencyConfig,
     TemplateConfig,
     ThemeConfig,
     RoutesConfig
};

class ComponentConfig {

	 private DependencyConfig $dependecy;

	 private TemplateConfig $template;

	 private ThemeConfig $theme;

	 private RoutesConfig $routes;

	 public function __construct(){
	 	 $this->dependecy = new DependencyConfig();

	 	 $this->template = new TemplateConfig();

	 	 $this->theme = new ThemeConfig();

	 	 $this->routes = new RoutesConfig();
	 }

	 public function template() : TemplateConfig {
	 	 return $this->template;
	 }
}