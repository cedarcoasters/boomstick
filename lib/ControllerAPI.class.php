<?php


namespace BoomStick\Lib;
use \BoomStick\Lib\Globals as G;

/**
 * ControllerValues - Static values that are used to hold the values set within a controller.
 *                    This avoids variable name collision.
 */
class ControllerValues extends Struct
{
	public $variables = array();
	public $layout    = [
		 'modulePath' => null
		,'layout' => 'default'
	];
	public $key       = null;
	public $value     = null;
}


abstract class ControllerAPI extends Struct
{
	protected $cValues;
	protected $modulePath;

	public function __construct()
	{
		if(gettype($this->cValues) != 'object') {
			$this->cValues = new ControllerValues();
		}
	}

	public function setModulePath($modulePath)
	{
		$this->modulePath = $modulePath;
	}

	public function before()
	{
		return null;
	}

	public function after()
	{
		return null;
	}

	public function notfound()
	{
		header("HTTP/1.0 404 Not Found");
		die('Request is invalid');
	}

	public function notAuthorized()
	{
		header("HTTP/1.0 401 Unauthorized");
		die('Request is not authorized.');
	}

	/**
	 * Validates that a redirect destination is safe (internal URL only).
	 *
	 * @param string $destination The redirect URL to validate
	 * @return bool True if the destination is safe
	 */
	protected function isValidRedirectDestination($destination)
	{
		if(!is_string($destination)) {
			return false;
		}
		if($destination === '/') {
			return true;
		}
		if(preg_match('#^/[^/\\\\].*$#', $destination) !== 1) {
			return false;
		}
		if(preg_match('/[\\\\@[:cntrl:][:space:]]/', $destination) === 1) {
			return false;
		}
		return true;
	}

	protected function redirect($destination)
	{
		if (!$this->isValidRedirectDestination($destination)) {
			throw new \InvalidArgumentException('Invalid redirect destination: external URLs not allowed');
		}
		header('HTTP/1.1 302 Found');
		header('Location: ' . $destination);
		exit;
	}

	protected function redirectPerm($destination)
	{
		if (!$this->isValidRedirectDestination($destination)) {
			throw new \InvalidArgumentException('Invalid redirect destination: external URLs not allowed');
		}
		header('HTTP/1.1 301 Moved Permanently');
		header('Location: ' . $destination);
		exit;
	}

	/**
	 * Redirect to an external URL whose host is on $allowedHosts.
	 */
	protected function redirectExternal($destination, array $allowedHosts)
	{
		if(count($allowedHosts) === 0) {
			throw new \InvalidArgumentException('Invalid redirect destination');
		}
		if(!is_string($destination) || filter_var($destination, FILTER_VALIDATE_URL) === false) {
			throw new \InvalidArgumentException('Invalid redirect destination');
		}
		$parsed = parse_url($destination);
		$scheme = (is_array($parsed) && isset($parsed['scheme'])) ? $parsed['scheme'] : '';
		if(!is_string($scheme) || (strcasecmp($scheme, 'http') !== 0 && strcasecmp($scheme, 'https') !== 0)) {
			throw new \InvalidArgumentException('Invalid redirect destination');
		}
		if(!is_array($parsed) || isset($parsed['user']) || isset($parsed['pass'])) {
			throw new \InvalidArgumentException('Invalid redirect destination');
		}
		$host = $parsed['host'] ?? '';
		if(!is_string($host) || $host === '') {
			throw new \InvalidArgumentException('Invalid redirect destination');
		}
		foreach($allowedHosts as $allowedHost) {
			if(is_string($allowedHost) && strcasecmp($allowedHost, $host) === 0) {
				header('HTTP/1.1 302 Found');
				header('Location: ' . $destination);
				exit;
			}
		}
		throw new \InvalidArgumentException('Invalid redirect destination');
	}

	public function renderJSON($output)
	{
		header('Content-Type: application/json');
		echo json_encode($output);
		return;
	}

	public function invalidRequest()
	{
		header("HTTP/1.0 405 Method Not Allowed");
		die('Method Not Allowed');
	}

	public function getRequestedPath()
	{
		return G::$request->getRequestedPath();
	}

	public function getParameters()
	{
		return G::$route->getParameters();
	}

	public function buildResponse()
	{
		return new APIResponse();
	}

	public function buildResponseField()
	{
		return new APIResponseField();
	}
}

class _APIResponse extends Struct
{
	public $status   = 'success';
	public $data     = null;

	public function __construct()
	{
		$this->data = new \stdClass();
	}

	public function statusIs($status)
	{
		return ($this->status == $status);
	}

	public function isSuccess()
	{
		$this->status = 'success';
	}

	public function isError()
	{
		$this->status = 'error';
	}

	public function isWarning()
	{
		$this->status = 'warning';
	}
}

class APIResponse extends _APIResponse
{

	public $messages = array();

	public function __construct()
	{
		parent::__construct();
	}

}

class APIResponseField extends _APIResponse
{
	public $field          = null;
	public $fieldType      = 'input';
	public $validity       = 'valid';
	public $message        = null;
	public $value          = null;
	public $actionRequired = null;

	public function __construct()
	{
		parent::__construct();
	}

	public function isValid()
	{
		$this->validity='valid';
	}

	public function isInvalid()
	{
		$this->validity='invalid';
	}

	public function typeInput()
	{
		$this->fieldType = 'input';
	}

	public function typeSelect()
	{
		$this->fieldType = 'select';
	}

	public function typeTextarea()
	{
		$this->fieldType = 'textarea';
	}
}
