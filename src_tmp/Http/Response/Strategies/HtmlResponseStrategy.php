<?php

namespace SaQle\Http\Response\Strategies;

use SaQle\Http\Request\Request;
use SaQle\Http\Response\Response;
use SaQle\Http\Message\Message;
use SaQle\Http\Response\Types\{
     HtmlResponse
};
use SaQle\Core\Components\{
     Tree,
     Renderer
};
use SaQle\Core\Support\AppStage;
use SaQle\Core\Ui\PageManager;

final class HtmlResponseStrategy implements ResponseStrategy {

     private function get_layout(Request $request, Message $result) : array {
        
         /**
          * The happy path:
          * 
          * 1. We have a route
          * 2. The app stage is AppStage::REQUEST_RESOLUTION
          * 2. The result is a SuccessMessage
          * */
         if(app()->has_reached(AppStage::RESPONSE_BOOTSTRAP) && $result->is_success() && $request->route){
             $layout = $request->route->layout ?? [];
             return array_merge([config('page_component')], $layout, [$request->route->target]);
         }  

         /**
          * If request hasn't reached resolution stage,
          * it means there was a short circuting at the request middleware
          * stage.
          * 
          * Therefore the result will be treated as a error result
          * no matter what it is.
          * 
          * NOTE: Redirects are handled in RedirectResponseStrategy
          * 
          * */
         if(!app()->has_reached(AppStage::REQUEST_RESOLUTION)){
             return [config('page_component'), config('error_component')."@get"];
         }

         /**
          * The request has reached resolution stage.
          * 
          * Assumptions
          * 1. A route exists: unless the developer was crazy and nullified the matched route
          *    in a middleware.
          * 2. The result is a fail result. If it were a success result,
          *    the happy path would have caught it
          * 3. The fail came from executing the controller method.
          * */
         return array_merge(
             [config('page_component')], 
             $request->route->layout ?? [], 
             [config('error_component')."@get"]
         );
     }

     private function get_fragment_layout(Request $request, Message $result) : array {
        
         /**
          * The happy path:
          * 
          * 1. We have a route
          * 2. The app stage is AppStage::REQUEST_RESOLUTION
          * 2. The result is a SuccessMessage
          * */
         if(app()->has_reached(AppStage::RESPONSE_BOOTSTRAP) && $result->is_success() && $request->route){
             return [$request->route->target];
         }  

         return [config('error_component')."@get"];
     }

     private function inject_page_header(string $html): string {

         $assets = PageManager::init()->output();

         return preg_replace_callback(
             '/<ui:(scripts|styles|meta|title)\s*(?:\/>|>(.*?)<\/ui:\1\s*>)/is',
             function (array $matches) use ($assets): string {

                 $type = $matches[1];

                 $default = isset($matches[2]) ? trim($matches[2]) : '';

                 $generated = match($type){
                     'scripts' => $assets['js_links'] ?? '',
                     'styles'  => $assets['css_links'] ?? '',
                     'meta'    => $assets['meta'] ?? '',
                     'title'   => $assets['title'] ?? '',
                     default   => '',
                 };

                 if($type === 'title'){
                     //generated title takes precedence over default title.
                     return $generated !== '' ? $generated : $default;
                 }

                 //meta, styles and scripts: preserve defaults and append generated content.
                 return $default."\n".$generated;
             },

             $html
         );
     }

     private function build_full_page(Request $request, Message $result){
         $layout = $this->get_layout($request, $result);

         $tree = new Tree()->build($request, $layout, $result);

         $html = (new Renderer($request))->render($tree);

         $html = $this->inject_page_header($html);
 
         return new HtmlResponse($html);
     }

     private function build_fragment(Request $request, Message $result) {

         $layout = $this->get_fragment_layout($request, $result);

         $tree = new Tree()->build($request, $layout, $result);

         $html = (new Renderer($request))->render($tree);

         $assets = PageManager::init()->output();

         return new HtmlResponse($html, headers: [
             'X-Saqle-Component' => $layout[0],
             'X-Saqle-Assets' => json_encode([
                 'css' => $assets['css'],
                 'js'  => $assets['js']
             ])
         ]);
     }
 
     public function build(Request $request, Message $result) : Response {

         if($request->is_async_request()){
             return $this->build_fragment($request, $result);
         }

         return $this->build_full_page($request, $result);
     }
}