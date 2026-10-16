<?php
/**    ____                       _____ __  _      __
 *    / __ )____  ____  ____ ___ / ___// /_(_)____/ /__
 *   / __  / __ \/ __ \/ __ `__ \\__ \/ __/ / ___/ //_/
 *  / /_/ / /_/ / /_/ / / / / / /__/ / /_/ / /__/ ,<
 * /_____/\____/\____/_/ /_/ /_/____/\__/_/\___/_/|_|
 *
 * BoomStick.com - A framework for high explosive performance
 * Copyright 2012 - 2025, BlazePHP.com
 *
 * Licensed under The MIT License
 * Any redistribution of this file's contents, both
 * as a whole, or in part, must retain the above information
 *
 * @license       MIT License (http://www.opensource.org/licenses/mit-license.php)
 * @copyright     Copyright 2012 - 2025, BlazePHP.com
 * @link          http://blazePHP.com
 */

namespace BoomStick\Lib\Data;

class Validate
{
	public static function checkMaxCharLength($value, $maxLength)
	{
		$vlen = strlen($value);
		if($vlen > (integer)$maxLength) {
			throw new \ValueError('The maximum length of the code is '.$maxLength.', ['.$vlen.' submitted]');
		}
	}

	public static function checkMaxNumericRange($value, $range)
	{
		if(abs($value) > $range) {
			throw new \ValueError('The value exceeds the max range.');
		}
	}

	public static function checkGreaterThanZero($value)
	{
		if((integer)$value <= 0) {
			throw new \ValueError('The value cannot be zero.');
		}
	}

	public static function isValidDBEntity($value)
	{
		if(preg_match('/[^a-z0-9\_]/', $value)) {
			throw new \ValueError('Invalid characters were found in ['.$value.'].  Only (a-z0-9_) are allowed. Try ['.preg_replace('/[^a-z0-9\_]/', '_', $value).']?');
		}
	}

	public static function isValidCode($value)
	{
		if(preg_match('/[^a-zA-Z0-9\_\-]/', $value)) {
			throw new \ValueError('Invalid characters were found in ['.$value.'].  Only (a-zA-Z0-9_-) are allowed. Try ['.preg_replace('/[^a-zA-Z0-9\_]/', '_', $value).']?');
		}
	}

	public static function isValidCodeUpperOnly($value)
	{
		if(preg_match('/[^A-Z0-9\_\-]/', $value)) {
			throw new \ValueError('Invalid characters were found in ['.$value.'].  Only (A-Z0-9_-) are allowed. Try ['.preg_replace('/[^A-Z0-9\_]/', '_', strtoupper($value)).']?');
		}
	}

	public static function isValidCodeLowerOnly($value)
	{
		if(preg_match('/[^a-z0-9\_\-]/', $value)) {
			throw new \ValueError('Invalid characters were found in ['.$value.'].  Only (a-z0-9_-) are allowed. Try ['.preg_replace('/[^a-z0-9\_]/', '_', strtolower($value)).']?');
		}
	}

	public static function isValidDBEntityCSV($value)
	{
		$parts = explode(',', $value);
		foreach($parts as $part) {
			self::isValidDBEntity($part);
		}
	}

	public static function isLinkURL($value)
	{
		if(filter_var($value, FILTER_VALIDATE_URL) === false) {
			throw new \ValueError('Invalid URL ['.$value.'] (example: https://google.com/)');
		}
	}
}
