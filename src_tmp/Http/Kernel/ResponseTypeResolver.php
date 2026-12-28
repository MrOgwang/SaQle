<?php
namespace SaQle\Http\Kernel;

use SaQle\Http\Request\Request;
use SaQle\Http\Response\ResponseType;

final class ResponseTypeResolver {

     //Ordered by framework preference when q-values tie.
     private const SUPPORTED = [
        'text/event-stream'     => ResponseType::SSE,
        'application/json'      => ResponseType::JSON,
        'text/html'             => ResponseType::HTML,
        'application/xhtml+xml' => ResponseType::HTML,
        'application/xml'       => ResponseType::XML,
        'text/xml'              => ResponseType::XML,
        'text/plain'            => ResponseType::TEXT,
     ];

     public static function resolve(Request $request): void {

         //API routes always return JSON.
         if($request->is_api_request()){
             $request->responsetype = ResponseType::JSON;
             return;
         }

         $accept = $request->header('Accept');
         $accept = $accept ? strtolower(trim((string)$accept)) : '*/*';

         //First, respect explicit content negotiation.
         $accepted = self::parse_accept_header($accept);

         foreach($accepted as $mime => $q){

             // A q-value of zero means the representation is unacceptable.
             if($q <= 0){
                 continue;
             }

             // Exact match.
             if(isset(self::SUPPORTED[$mime])){
                 $request->responsetype = self::SUPPORTED[$mime];

                 return;
             }

             // Global wildcard.
             if($mime === '*/*'){
                 $request->responsetype = self::expects_json($request) ? ResponseType::JSON : ResponseType::HTML;

                 return;
             }

             // Subtype wildcard, e.g. application/* or text/*.
             if(str_ends_with($mime, '/*')){

                 $type = substr($mime, 0, -2);

                 foreach(self::SUPPORTED as $supported => $response_type){

                     if(str_starts_with($supported, $type.'/')){
                         $request->responsetype = $response_type;

                         return;
                     }
                 }
             }
         }

         //Fallback heuristics only when Accept didn't resolve the response.
         if(self::expects_json($request)){
             $request->responsetype = ResponseType::JSON;

             return;
         }

         $request->responsetype = ResponseType::HTML;
     }
     

     /**
         * Parse Accept header into ordered mime => q array.
         *
         * Example:
         *
         * Accept:
         * text/html,
         * application/xhtml+xml,
         * application/xml;q=0.9,
         * *\/*;q=0.8
         *
         * becomes:
         *
         * [
         *   'text/html' => 1.0,
         *   'application/xhtml+xml' => 1.0,
         *   'application/xml' => 0.9,
         *   '*\/*' => 0.8
         * ]
     */
     private static function parse_accept_header(string $header): array {
         $results = [];

         foreach(explode(',', $header) as $part){
             $part = trim($part);
             if($part === ''){
                 continue;
             }

             $segments = array_map('trim', explode(';', $part));
             $mime = strtolower(array_shift($segments));
             $q = 1.0;

             foreach($segments as $segment){
                 if(str_starts_with($segment, 'q=')){
                     $q = (float)substr($segment, 2);
                     break;
                 }
             }

             $results[$mime] = $q;
         }

         //Sort descending by q-value.
         arsort($results, SORT_NUMERIC);

         return $results;
     }

     //detect modern fetch/ajax/api expectations
     private static function expects_json(Request $request): bool {
         $fetch_mode = strtolower((string)$request->header('Sec-Fetch-Mode'));
         $fetch_dest = strtolower((string)$request->header('Sec-Fetch-Dest'));

         //Traditional ajax.
         if(strtolower((string)$request->header('X-Requested-With')) === 'xmlhttprequest'){
             return true;
         }

         //Fetch/XHR requests.
         if(in_array($fetch_mode, ['cors', 'same-origin'], true) && $fetch_dest !== 'document'){
             return true;
         }

         return false;
     }

     private static function expects_html($request): bool {
         $fetch_mode = strtolower((string)$request->header('Sec-Fetch-Mode'));
         $fetch_dest = strtolower((string)$request->header('Sec-Fetch-Dest'));

         if($fetch_mode === 'navigate' && $fetch_dest === 'document'){
             return true;
         }

         return false;
     }
}