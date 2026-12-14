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

use \BoomStick\Lib\Debug as D;
use \BoomStick\Lib\Struct;
use \BoomStick\Lib\Data\Db\Connect;
use \BoomStick\Lib\Data\Db\ConnectMySQL;

abstract class Manager extends Struct
{
	protected $conn;
	protected $table;

	public static function new(): static
	{
		return new static();
	}

	protected function table($name)
	{
		$this->table = $name;
	}

	public function __get($table)
	{
		$this->table = $table;
		return $this; //->initRow()->fromTable($table);
	}

	/** Not SQL quoting. The result must not be concatenated into SQL. */
	public function quote($value)
	{
		$quoted = $this->conn->pdo->quote($value);
		return strtolower(preg_replace(['/^\'/', '/\'$/'], '', (string)$quoted));
	}

	public function getFields()
	{
		if(empty($this->table)) {
			$message = 'You are executing '.__CLASS__.'::'.__FUNCTION__.' before establishing the table name to pull the row from.';
			throw new \LogicException($message);
		}

		return $this->conn->initTable()->desc($this->table);
	}

	public function row($fieldSet=[], $tabIndexStart=1)
	{
		if(empty($this->table)) {
			$message = 'You are executing '.__CLASS__.'::'.__FUNCTION__.' before establishing the table name to pull the row from.';
			throw new \LogicException($message);
		}

		$tableConfig = null;
		$configMethod = 'CONFIG_'.$this->table;
		if(method_exists($this, $configMethod)) {
			$method = new \ReflectionMethod($this, $configMethod);
			$tableConfig = ($method->getNumberOfParameters() >= 1)
				? $this->{$configMethod}($tabIndexStart)
				: $this->{$configMethod}();
		}

		return $this->conn->initRow(tableConfig:$tableConfig, fieldSet:$fieldSet)->fromTable($this->table);
	}

	public function lyst()
	{
		if(empty($this->table)) {
			$message = 'You are executing '.__CLASS__.'::'.__FUNCTION__.' before establishing the table name to pull the lyst from.';
			throw new \LogicException($message);
		}
		$tableConfig = (method_exists($this, 'CONFIG_'.$this->table))
			? $this->{'CONFIG_'.$this->table}()
			: null;
		return $this->conn->initLyst($tableConfig)->fromTable($this->table);
	}

	public function __set($property, $value)
	{
		$reflector = new \ReflectionClass($this);

		if ($reflector->hasProperty($property) && $reflector->getProperty($property)->name === $property) {

			switch($property) {
				case 'type':
					$this->setType($value);
					break;

				default;
					$this->{$property} = $value;
					break;
			}
			return;
		}

		parent::__set($property, $value);
	}


	public function __construct(?Connect $conn=null)
	{
		if($conn !== null) {
			$this->conn = $conn;
			return;
		}

		$dsn = getenv('BS_DB_DSN');
		$user = getenv('BS_DB_USER');
		$password = getenv('BS_DB_PASSWORD');
		if(!is_string($dsn) || $dsn === '' || !is_string($user) || $user === '' || !is_string($password) || $password === '') {
			throw new \LogicException('Database connection is not configured.');
		}

		$this->conn = new ConnectMySQL($dsn, $user, $password);
	}

	public function makeConfigFields()
	{
		$fields = new \stdClass();

		$fields->id = FieldOverride::new()
			->hidden(true)
			->onNewFunc(function(){
				return 'NEW';
			});

		$fields->time_created = FieldOverride::new()
			->sqlOnInsert('NOW()')
			->immutable(true)
			->ignore(true);

		$fields->time_modified = FieldOverride::new()
			->immutable(true)
			->ignore(true);

		return $fields;
	}


	public static function pivotRowsByKey($rowsRaw, $keyField='id')
	{
		$rows = [];
		foreach($rowsRaw as $row) {
			$rows[$row[$keyField]] = $row;
		}
		return $rows;
	}

	public static function pivotRowsForSelect($rowsRaw, $displayField, $keyField='id', $showKey=false)
	{
		$rows = [];
		foreach($rowsRaw as $row) {
			$rows[$row[$keyField]] = ($showKey === true)
				? '['.$row[$keyField].'] '.$row[$displayField]
				: $row[$displayField];
		}
		return $rows;
	}
}