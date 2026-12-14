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

use PDO;

class Row
{
	private $conn;
	private $tableName;
	private $tableObj;
	private $tableConfig;

	private $fieldChecksums = [];
	private $fields;
	private $fieldSet = [];


	public function __get($property)
	{
		if(isset($this->fields[$property])) {
			return $this->fields[$property];
		}

		$message = 'The field ['.$property.'] does not exist in the table ['.$this->tableName.']';
		throw new \OutOfBoundsException($message);
	}

	public function __set($property, $value)
	{
		if(isset($this->fields[$property])) {
			$this->fields[$property]->value = $value;
			return;
		}

		$message = 'The field ['.$property.'] does not exist in the table ['.$this->tableName.']';
		throw new \OutOfBoundsException($message);
	}

	public function __construct(Connect $conn, $tableConfig, $fieldSet=[])
	{
		$this->conn        = $conn;
		$this->tableConfig = $tableConfig;
		$this->fieldSet    = $fieldSet;
	}

	public function fields()
	{
		return $this->fields;
	}

	public function fromTable($tableName, array $fieldSet=[])
	{
		$safeTable = Table::validateIdentifier($tableName);
		$fieldSet = (count($fieldSet) > 0) ? $fieldSet : $this->fieldSet;
		$this->tableObj  = $this->conn->initTable();
		$this->fields    = $this->tableObj->desc($safeTable, $fieldSet);
		$this->tableName = $safeTable;
		return $this;
	}

	public function isNew()
	{
		$this->applyFieldOverrides();

		foreach($this->fields as $fieldName => $fieldObj) {
			if(is_callable($fieldObj->onNewFunc)) {
				$func = $fieldObj->onNewFunc;
				$this->fields[$fieldName]->value = $func($this->fields[$fieldName]->default);
			}
		}

		return $this;
	}

	public function byWhere($clause, $parameters)
	{
		if(empty($this->tableName) || empty($this->fields)) {
			$message = __CLASS__.'::'.__FUNCTION__.' - Call fromTable() before loading a row.';
			throw new \LogicException($message);
		}

		$safeTable = Table::validateIdentifier($this->tableName);
		if(!is_array($parameters)) {
			throw new \InvalidArgumentException(__CLASS__.'::'.__FUNCTION__.' - parameters must be an array.');
		}
		$clause = Table::validateSqlFragment($clause);

		$sql = 'SELECT * FROM `'.$safeTable.'` WHERE '.$clause;
		$stmt = $this->conn->pdo->prepare($sql);
		$stmt->execute($parameters);
		$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
		$count = count($rows);

		if($count < 1) {
			throw new \OutOfBoundsException(__CLASS__.'::'.__FUNCTION__.' - No records exist for the criteria specified in the table ['.$this->tableName.']');
		}
		if($count > 1) {
			throw new \OutOfBoundsException(__CLASS__.'::'.__FUNCTION__.' - The match is ambiguous ('.$count.' found)');
		}

		$this->fieldChecksums = [];
		foreach($rows[0] as $field => $value) {
			if(!isset($this->fields[$field])) {
				continue;
			}
			$this->fieldChecksums[$field] = self::checksumHash($value);
		}
		$this->populate($rows[0]);
		$this->applyFieldOverrides();

		return $this;
	}

	public function byId($id)
	{
		if(empty($this->tableName) || empty($this->fields)) {
			$message = 'You are executing '.__CLASS__.'::'.__FUNCTION__.' before establishing the table to pull the row from.  [$row->fromTable(\'your_table\')->byId(123);]';
			throw new \LogicException($message);
		}

		$this->byField('id', $id);

		return $this;
	}


	public function byField($field, $value)
	{
		if(empty($this->tableName) || empty($this->fields)) {
			$message = 'You are executing '.__CLASS__.'::'.__FUNCTION__.' before establishing the table to pull the row from.  [$row->fromTable(\'your_table\')->byField(\'my_table\', 123);]';
			throw new \LogicException($message);
		}

		$safeField = Table::validateIdentifier($field);
		return $this->byWhere('`'.$safeField.'` = :value', [':value' => $value]);
	}

	public function existsByField($field, $value)
	{
		try {
			$this->byField($field, $value);
			return true;
		}
		catch(\OutOfBoundsException $e) {
			if(stripos($e->getMessage(), 'no records exist') !== false) {
				return false;
			}
			throw $e;
		}
	}

	public function populate($rowValues)
	{
		foreach($rowValues as $field => $value)
		{
			if(isset($this->fields[$field])) {
				$this->fields[$field]->value = $value;
			}
		}

		return $this;
	}


	public function save($force=false)
	{
		if($this->fields['id']->value === 'NEW') {
			return $this->insert($force);
		}
		else {
			return $this->update($force);
		}
	}

	public function delete()
	{
		if(empty($this->tableName) || empty($this->fields) || !isset($this->fields['id'])) {
			throw new \LogicException(__CLASS__.'::'.__FUNCTION__.' - id is missing or new, so delete did not run');
		}

		$id = $this->fields['id']->value;
		if($id === null || $id === '' || $id === 'NEW') {
			throw new \LogicException(__CLASS__.'::'.__FUNCTION__.' - id is missing or new, so delete did not run');
		}

		$safeTable = Table::validateIdentifier($this->tableName);
		$stmt = $this->conn->pdo->prepare('DELETE FROM `'.$safeTable.'` WHERE `id` = :id');
		$stmt->bindValue(':id', $id);
		$stmt->execute();
	}


	private static function checksumValue($value)
	{
		if(is_numeric($value) && preg_match('/^[0-9]+$/', (string)$value)) {
			$value = (int)$value;
		}
		elseif(is_numeric($value) && preg_match('/^[0-9]+\.[0-9]+$/', (string)$value)) {
			$value = (float)$value;
		}
		else {
			$value = (!empty($value)) ? $value : '';
		}

		return $value;
	}

	private static function checksumHash($value)
	{
		return hash('sha256', (string)self::checksumValue($value));
	}

	private function validateField($fieldObj, $force)
	{
		$value = $fieldObj->value;

		if(is_callable($fieldObj->preSaveFunc)) {
			$func = $fieldObj->preSaveFunc;
			$value = $func($value);
		}

		if($force === true) {
			return $value;
		}

		if(is_callable($fieldObj->validateFunc)) {
			$func = $fieldObj->validateFunc;
			$func($value);
		}

		$requiredIf = $fieldObj->requiredIf;
		if(!empty($requiredIf) && isset($requiredIf->otherField)) {
			if(!isset($this->fields[$requiredIf->otherField])) {
				throw new \ValueError(__CLASS__.'::'.__FUNCTION__.' - The other field ['.$requiredIf->otherField.'] does not exist.');
			}

			$otherValue = $this->fields[$requiredIf->otherField]->value;
			$matches = false;
			if(!empty($requiredIf->value) && $otherValue == $requiredIf->value) {
				$matches = true;
			}
			if(!empty($requiredIf->contains) && str_contains((string)$otherValue, (string)$requiredIf->contains)) {
				$matches = true;
			}
			if($matches && (string)$value === '') {
				throw new \ValueError($fieldObj->label.' ['.$fieldObj->name.'] is required.');
			}
		}
		elseif($fieldObj->required === true && (string)$value === '') {
			throw new \ValueError($fieldObj->label.' ['.$fieldObj->name.'] is required.');
		}

		return $value;
	}

	private function captureFieldError($fieldName, \Throwable $error, &$fieldsError, &$status, $value)
	{
		if($error instanceof \ValueError && str_contains($error->getMessage(), 'does not exist')) {
			throw $error;
		}
		if($error instanceof \ValueError) {
			$fieldsError[$fieldName] = ['message' => $error->getMessage(), 'system_message' => $error->getMessage(), 'dataSent' => $value];
			$status = 'error';
			return;
		}
		if($error instanceof \ArgumentCountError) {
			$fieldsError[$fieldName] = ['message' => $error->getMessage()];
			$status = 'error';
			return;
		}
		throw $error;
	}


	private function insert($force)
	{
		$status        = 'success';
		$fieldsUpdated = [];
		$fieldsError   = [];
		foreach($this->fields as $fieldName => $fieldObj) {
			$value = $fieldObj->value;
			try {
				if(is_callable($fieldObj->onNewFunc)) {
					$func = $fieldObj->onNewFunc;
					$value = $func($value);
					$fieldObj->value = $value;
				}
				$value = $this->validateField($fieldObj, $force);
			}
			catch(\ValueError | \ArgumentCountError $e) {
				$this->captureFieldError($fieldName, $e, $fieldsError, $status, $value);
			}
			$this->fields[$fieldName]->value = $value;
		}
		if($status == 'error') {
			return [
				 'status'            => $status
				,'fields_updated'    => []
				,'fields_with_error' => $fieldsError
			];
		}

		try {

			$fieldsSQL  = [];
			$columns    = [];
			$valuesSQL  = [];
			$bindFields = [];
			$sqlite = ($this->conn->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite');

			$safeTable = Table::validateIdentifier($this->tableName);

			foreach($this->fields as $field => $fieldObj) {
				$safeField = Table::validateIdentifier($field);
				if(in_array($field, ['id', 'time_modified']) || $fieldObj->sqlSkipInsert === true) {
					continue;
				}
				elseif($field == 'time_created') {
					if($sqlite) {
						$columns[] = '`time_created`';
						$valuesSQL[] = "datetime('now')";
					}
					else {
						$fieldsSQL[] = '`time_created` = NOW()';
					}
					continue;
				}

				if(!empty($fieldObj->sqlOnInsert)) {
					$fragment = Table::validateSqlFragment($fieldObj->sqlOnInsert);
					if($sqlite) {
						$columns[] = '`'.$safeField.'`';
						$valuesSQL[] = $fragment;
					}
					else {
						$fieldsSQL[] = '`'.$safeField.'` = '.$fragment;
					}
					continue;
				}

				if($fieldObj->immutable === true || $fieldObj->ignore === true) {
					continue;
				}
				elseif((string)$fieldObj->value == '') {
					continue;
				}

				if($sqlite) {
					$columns[] = '`'.$safeField.'`';
					$valuesSQL[] = ':'.$field;
				}
				else {
					$fieldsSQL[] = '`'.$safeField.'` = ?';
				}
				$bindFields[] = $field;
			}

			if($sqlite) {
				$sql = 'INSERT INTO `'.$safeTable.'` ('.implode(', ', $columns).') VALUES ('.implode(', ', $valuesSQL).')';
			}
			else {
				$sql = 'INSERT INTO `'.$safeTable.'` SET '.implode(', ', $fieldsSQL);
			}

			$stmt = $this->conn->pdo->prepare($sql);

			$position = 1;
			foreach($bindFields as $fieldName) {
				$value = $this->fields[$fieldName]->value;
				if($sqlite) {
					$stmt->bindValue(':'.$fieldName, $value);
				}
				else {
					$stmt->bindValue($position, $value);
					$position++;
				}
				$fieldsUpdated[$fieldName] = $value;
			}

			$stmt->execute();

			$newId = $this->conn->pdo->lastInsertId();
		}
		catch(\PDOException $e) {
			error_log($e->getMessage());
			return [
				 'status' => 'error'
				,'message' => 'The data submitted is invalid.'
				,'fields_updated'    => []
				,'fields_with_error' => []
			];
		}

		return [
			 'status'            => 'success'
			,'message'           => null
			,'id_created'        => $newId
			,'fields_updated'    => $fieldsUpdated
			,'fields_with_error' => []
		];

	}

	private function update($force)
	{
		$status        = 'success';
		$fieldsError   = [];
		$prepared      = [];

		foreach($this->fields as $fieldName => $fieldObj) {
			if(in_array($fieldName, ['id', 'time_created', 'time_modified']) || $fieldObj->sqlSkipUpdate === true || $fieldObj->immutable === true || $fieldObj->ignore === true) {
				continue;
			}

			$value = $fieldObj->value;
			try {
				$value = $this->validateField($fieldObj, $force);
			}
			catch(\ValueError | \ArgumentCountError $e) {
				$this->captureFieldError($fieldName, $e, $fieldsError, $status, $value);
				continue;
			}
			$this->fields[$fieldName]->value = $value;
			$prepared[$fieldName] = $value;
		}

		if($status === 'error') {
			return [
				 'status'            => $status
				,'fields_updated'    => []
				,'fields_with_error' => $fieldsError
			];
		}

		$changedFields = [];
		foreach($prepared as $fieldName => $value) {
			$stored = $this->fieldChecksums[$fieldName] ?? null;
			if($stored === null || $stored !== self::checksumHash($value)) {
				$changedFields[] = $fieldName;
			}
		}

		if(count($changedFields) <= 0) {
			return [
				 'status'            => $status
				,'fields_updated'    => []
				,'fields_with_error' => []
			];
		}

		$fieldsUpdated = [];
		$safeTable = Table::validateIdentifier($this->tableName);
		foreach($changedFields as $fieldName) {
			try {
				$safeFieldName = Table::validateIdentifier($fieldName);
				$sql = 'UPDATE `'.$safeTable.'` SET `'.$safeFieldName.'` = :'.$fieldName.' WHERE `id` = :id';
				$stmt = $this->conn->pdo->prepare($sql);
				$id = $this->fields['id']->value;
				$stmt->bindValue(':id', $id);

				$fieldValue = $prepared[$fieldName];
				$stmt->bindValue(':'.$fieldName, $fieldValue);
				$stmt->execute();
				$fieldsUpdated[$fieldName] = $fieldValue;
			}
			catch(\PDOException $e) {
				error_log($e->getMessage());
				$fieldsError[$fieldName] = ['message' => 'The data submitted is invalid.', 'dataSent' => $prepared[$fieldName]];
				$status = 'error';
			}
			catch(\Exception $e) {
				$fieldsError[$fieldName] = ['message' => $e->getMessage(), 'system_message' => $e->getMessage()];
				$status = 'error';
			}
		}

		return [
			 'status'            => $status
			,'fields_updated'    => $fieldsUpdated
			,'fields_with_error' => $fieldsError
		];
	}


	public function valueFor($field)
	{
		if(!isset($this->fields[$field])) {
			$message = 'The field ['.(string)$field.'] does not exist in the table ['.$this->tableName.']';
			throw new \OutOfBoundsException($message);
		}
		return $this->fields[$field]->value;
	}


	private function setAttribute($attribute, $fields, $value)
	{
		foreach($fields as $field) {
			$this->fields[$field]->{$attribute} = $value;
		}
	}

	public function setImmutable(array $fields=[], $value=true)
	{
		$fields = (empty($fields)) ? array_keys($this->fields) : $fields;
		$this->setAttribute(attribute:'immutable', fields:$fields, value:$value);
		return $this;
	}

	public function setHidden(array $fields=[], $value=true)
	{
		$fields = (empty($fields)) ? array_keys($this->fields) : $fields;
		$this->setAttribute(attribute:'hidden', fields:$fields, value:$value);
		return $this;
	}

	public function setIgnore(array $fields=[], $value=true)
	{
		$fields = (empty($fields)) ? array_keys($this->fields) : $fields;
		$this->setAttribute(attribute:'ignore', fields:$fields, value:$value);
		return $this;
	}

	public function applyFieldOverrides()
	{
		if(empty($this->tableConfig)) {
			return $this;
		}

		foreach($this->tableConfig as $name => $override)
		{
			if(is_array($override->overridden) && count($override->overridden) > 0) {
				foreach($override->overridden as $property) {
					if(isset($this->fields[$name])) {
						$this->fields[$name]->{$property} = $override->{$property};
					}
				}
			}
		}

		return $this;
	}


}
