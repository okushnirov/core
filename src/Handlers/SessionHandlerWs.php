<?php

namespace okushnirov\core\Handlers;

use okushnirov\core\Library\{Config, Curl};
use okushnirov\core\Library\Enums\Charset;

final class SessionHandlerWs
  implements \SessionHandlerInterface, \SessionIdInterface, \SessionUpdateTimestampHandlerInterface
{
  private ?array $config = null;
  private int $timeout = 5;
  
  public function __construct()
  {
    session_set_save_handler($this);
  }
  
  public function close():bool
  {
    return true;
  }
  
  public function create_sid():string
  {
    return session_create_id();
  }
  
  public function destroy(string $id):bool
  {
    return 0 === (int)($this->ws('destroy', ['id' => $id])['error'] ?? -1);
  }
  
  public function gc(int $max_lifetime):int | false
  {
    $response = $this->ws('gc', ['max_lifetime' => $max_lifetime]);
    
    return 0 === (int)($response['error'] ?? -1) ? (int)($response->count ?? 0) : false;
  }
  
  public function open(string $path, string $name):bool
  {
    return true;
  }
  
  public function read(string $id):string | false
  {
    $response = $this->ws('read', ['id' => $id]);
    
    return 0 === (int)($response['error'] ?? -1) ? trim($response->data ?? '') : false;
  }
  
  public function updateTimestamp(string $id, string $data):bool
  {
    return $this->write($id, $data);
  }
  
  public function validateId(string $id):bool
  {
    $response = $this->ws('validate', ['id' => $id]);
    
    return !is_null($response)
      && 0 === (int)($response['error'] ?? -1)
      && 1 === (int)($response['valid'] ?? 0);
  }
  
  public function write(string $id, string $data):bool
  {
    return 0 === (int)($this->ws('write', [
        'id' => $id,
        'data' => $data
      ])['error'] ?? -1);
  }
  
  private function ws(string $method, array $data = []):?\SimpleXMLElement
  {
    if (null === $this->config) {
      Config::load(['session.php']);
    }
    
    $this->config ??= Config::get('session') ?? null;
    
    if (empty($this->config)) {
      throw new \Exception('Empty session settings');
    }
    
    $request = new \DOMDocument('1.0', Charset::UTF8->value);
    $root = $request->appendChild($request->createElement('request'));
    $root->setAttribute('method', $method);
    $root->setAttribute('ip', trim($_SERVER['REMOTE_ADDR'] ?? ''));
    
    foreach ($data as $key => $value) {
      htmlspecialchars($value, ENT_XML1)
        |> (fn(string $x) => $request->createElement($key, $x))
        |> $root->appendChild(...);
    }
    
    $request->formatOutput = true;
    
    $response = Curl::exec($this->config['url'.(TEST_SERVER ? 'Test' : '')] ?? $this->config['url'] ?? '', [
      'Content-Type: application/xml;charset=utf-8'
    ], $request->saveXML(), timeout: $this->timeout);
    
    try {
      $xml = $response && 200 === Curl::$curlHttpCode ? new \SimpleXMLElement($response) : null;
    } catch (\Exception $e) {
      trigger_error(__METHOD__.' Exception '.$e->getMessage()." [{$e->getCode()}]");
      $xml = null;
    }
    
    return $xml;
  }
}