<?php

namespace okushnirov\core\Render\Items\Options;

use okushnirov\core\Handlers\ErrorHandler;

class OptionsSQL
{
  private static bool $isDebug = false;
  
  public static function get(?\SimpleXMLElement $xml):array
  {
    $query = (string)($xml['sql'] ?? '');
    
    if (empty($query)) {
      return [];
    }
    
    $code = "\$SQL = \"$query\";";
    $SQL = '';
    
    eval($code);
    
    if (self::$isDebug) {
      ErrorHandler::debug(__METHOD__."\nPrepare\n$code\nResult\n$SQL");
    }
    
    return new Options()::fill($xml, $SQL);
  }
}