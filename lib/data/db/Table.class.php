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

namespace BoomStick\Lib\Data\Db;

use BoomStick\Lib\Data\Field;

abstract class Table
{
	protected $conn;


	public function __construct(Connect $conn)
	{
		$this->conn = $conn;
	}

	/**
	 * Validates a SQL identifier (table or column name) to prevent SQL injection.
	 * Only allows alphanumeric characters and underscores, must start with letter or underscore.
	 *
	 * @param string $identifier The identifier to validate
	 * @return string The validated identifier
	 * @throws \InvalidArgumentException If the identifier is invalid
	 */
	public static function validateIdentifier(string $identifier): string
	{
		if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]{0,63}$/', $identifier)) {
			throw new \InvalidArgumentException("Invalid SQL identifier: " . substr($identifier, 0, 64));
		}
		return $identifier;
	}

	/**
	 * Rejects an empty SQL fragment and statement or comment separators.
	 */
	public static function validateSqlFragment($fragment): string
	{
		if(!is_string($fragment) || $fragment === '') {
			throw new \InvalidArgumentException(__CLASS__.'::'.__FUNCTION__.' - SQL fragment must be a non-empty string.');
		}
		if(preg_match('/;|--|\/\*|\*\/|#|\x00/', $fragment) === 1) {
			throw new \InvalidArgumentException(__CLASS__.'::'.__FUNCTION__.' - SQL fragment is not allowed.');
		}
		return $fragment;
	}

	abstract public function desc(string $table, array $fieldSet=[], bool $print=false);

	protected function makeField(string $name, string $type, $default, bool $immutable, bool $hidden)
	{
		$field = new Field($type);
		$field->name      = $name;
		$field->label     = ucwords(implode(' ', explode('_', $name)));
		$field->default   = $default;
		$field->immutable = $immutable;
		$field->hidden    = $hidden;
		$field->ignore    = false;
		return $field;
	}

	protected function finishDesc(array $desc, bool $print)
	{
		if($print === true) {
			header('Content-Type: application/json');
			echo json_encode($desc);
			exit;
		}
		return $desc;
	}
}
