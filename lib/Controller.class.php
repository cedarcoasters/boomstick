<?php

namespace BoomStick\Lib;
use BoomStick\Lib\Globals as G;
use BoomStick\Lib\ControllerAPI;
use BoomStick\Lib\Debug as D;


/**
 * Controller
 *
 * @author    Matt Roszyk <me@mattroszyk.com>
 * @package   Blaze.Core
 *
 */
abstract class Controller extends ControllerAPI
{
	/**
	 * This used to set the values that will be parsed into the view files.  When
	 * you set controller attribute other than the three reserved (viewPath,
	 * viewFiles, values), the value is stored inside of values and is then
	 * parsed into the view files when buildViews is called.
	 *
	 * $param $key The key/name of the variable to store
	 * $return The value, if it exists inside of the values array
	 */
	public function __get($key)
	{
		return (isset($this->cValues->variables[$key])) ? $this->cValues->variables[$key] : null;
	}



	/**
	 * Used to set the values to be parsed into the view files.  See self::__get()
	 * for more information
	 *
	 * @param $key The key to store the value under in values
	 * @value The actual value of the key
	 */
	public function __set($key, $value)
	{
		if(gettype($this->cValues) != 'object') {
			$this->cValues = new ControllerValues();
		}
		$this->cValues->variables[$key] = $value;
	}



	/**
	 * Sets the layout to be used
	 *
	 * @param $layout
	 * @return - void
	 */
	public function setLayout($layout='default', $moduleOveride=null): void
	{
		$modulePath = $this->modulePath;
		if(!is_null($moduleOveride) && preg_match('/^[a-z0-9\-_]+$/', $moduleOveride)) {
			$modulePath = str_replace(G::$route->moduleBasename(), $moduleOveride, $modulePath);
		}

		if(!file_exists($modulePath.'/render/layout/'.$layout.'.layout.php')) {
			throw new \Exception( implode(' ', array(
				 __CLASS__.'::'.__FUNCTION__
				,' - The layout file ['.$layout.'] specified does not exist.'
			)));
		}
		if(gettype($this->cValues) != 'object') {
			$this->cValues = new ControllerValues();
		}

		$this->cValues->layout = [
			 'modulePath' => $modulePath
			,'layout'     => $layout
		];
	}





	/**
	 * Renders the output using a layout if one has been set
	 */
	private function processLayout($returnContent)
	{

		if(!file_exists($this->cValues->layout)) {
			throw new \Exception( implode(' ', array(
				 __CLASS__.'::'.__FUNCTION__
				,' - The layout file ['.$this->cValues->layout.'] does not exist'
			)));
		}

		return $this->includeWithVariables($this->cValues->layout, $returnContent);
	}




	/**
	 * Renders the output and returns the value
	 */
	public function renderReturn()
	{
		// D::printre($this->cValues->layout);
		return $this->processFile('layout', $this->cValues->layout, true);
	}

	/**
	 * Renders the output to the screen
	 */
	public function render()
	{
		return $this->processFile('layout', $this->cValues->layout, false);
	}

	public function renderView($file)
	{
		return $this->processFile('view', $file, false);
	}

	public function renderViewCSS($file)
	{
		header('Content-Type: text/css');
		return $this->processFile('view', $file, false);
	}

	public function renderViewXML($file)
	{
		header('Content-Type: application/xml');
		return $this->processFile('view', $file, false);
	}

	public function renderViewTXT($file)
	{
		header('Content-Type: text/plain');
		return $this->processFile('view', $file, false);
	}

	public function insertRoute($name, $parameters)
	{
		return G::$route->byName($name, $parameters);
	}

	public function insertElement($file)
	{
		return $this->processFile('element', $file, true);
	}

	public function insertView($file)
	{
		return $this->processFile('view', $file, true);
	}

	public function insertStyle($file)
	{
		return $this->processFile('style', $file, true);
	}

	public function insertScript($file)
	{
		return $this->processFile('script', $file, true);
	}

	/**
	 * Validates a file name to prevent path traversal attacks.
	 * Only allows alphanumeric characters, hyphens, underscores, and forward slashes for subdirectories.
	 *
	 * @param string $file The file name to validate
	 * @return string The validated file name
	 * @throws \InvalidArgumentException If the file name contains invalid characters
	 */
	private function validateFileName($file)
	{
		// Remove any null bytes
		$file = str_replace("\0", '', $file);
		
		// Check for path traversal attempts
		if (preg_match('/\.\./', $file) || preg_match('/^\//', $file)) {
			throw new \InvalidArgumentException('Invalid file name: path traversal not allowed');
		}
		
		// Only allow safe characters (alphanumeric, hyphen, underscore, forward slash for subdirs)
		if (!preg_match('/^[a-zA-Z0-9_\-\/]+$/', $file)) {
			throw new \InvalidArgumentException('Invalid file name: contains disallowed characters');
		}
		
		return $file;
	}

	private function processFile($type, $file, $returnContent)
	{
		$modulePath = $this->modulePath;

		switch($type) {
			case 'view':
				$fileDir   = 'view';
				$extention = 'view';
				break;

			case 'layout':
				$modulePath = (!empty($file['modulePath']) && file_exists($file['modulePath']))
					? $file['modulePath']
					: $modulePath;
				$file       = $file['layout'];
				$fileDir    = 'layout';
				$extention  = 'layout';
				break;

			case 'element':
				$fileDir   = 'element';
				$extention = 'element';
				break;

			case 'script':
				$fileDir   = 'script';
				$extention = 'script';
				break;

			case 'style':
				$fileDir   = 'style';
				$extention = 'style';
				break;
		}
		
		// Validate file name to prevent path traversal
		$file = $this->validateFileName($file);
		$fileLoc = $modulePath.'/render/'.$fileDir.'/'.$file.'.'.$extention.'.php';
		
		// Additional check: ensure the resolved path is within the expected directory
		$realPath = realpath(dirname($fileLoc));
		$expectedBase = realpath($modulePath.'/render/'.$fileDir);
		if ($realPath === false || $expectedBase === false || strpos($realPath, $expectedBase) !== 0) {
			throw new \Exception( implode(' ', array(
				 __CLASS__.'::'.__FUNCTION__
				,' - Invalid file path detected.'
			)));
		}

		if(!file_exists($fileLoc)) {
			throw new \Exception( implode(' ', array(
				 __CLASS__.'::'.__FUNCTION__
				,' - The file ['.$fileLoc.'] was not found.'
			)));
		}


		return $this->includeWithVariables($fileLoc, $returnContent);
	}

	private function includeWithVariables($fileLoc, $returnContent)
	{
		$variables = array();
		foreach($this->cValues->variables as $key => $value) {
			if(!is_string($key) || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key) !== 1) {
				throw new \InvalidArgumentException(__CLASS__.'::'.__FUNCTION__.' - Invalid view variable name');
			}
			$variables[$key] = $value;
		}

		$render = function() use ($fileLoc, $variables) {
			extract($variables, EXTR_SKIP);
			include($fileLoc);
		};

		if($returnContent === true) {
			ob_start();
			$render();
			$content = ob_get_contents();
			ob_end_clean();
			return $content;
		}

		$render();
		return true;
	}
}
