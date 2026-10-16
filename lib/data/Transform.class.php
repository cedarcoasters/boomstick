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

class Transform
{
	public static function percentToDecimal($value, $divisor=100)
	{
		return (floatval(preg_replace('/[^0-9\.\-]/', '', (string)$value)) / $divisor);
	}

	public static function arrayToCSV($value, $delimiter=',')
	{
		if(!is_array($value) && empty((string)$value)) {
			return '';
		}
		elseif(!is_array($value)) {
			return $value;
		}
		return implode($delimiter, $value);
	}
}
