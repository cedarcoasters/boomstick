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

class Lyst
{
	private $conn;
	private $tableName;
	private $tableObj;
	private $tableConfig;

	public $fields;
	public $validFieldNames;

	public function __construct(Connect $conn, $tableConfig=null)
	{
		$this->conn        = $conn;
		$this->tableConfig = $tableConfig;
	}

	public function fromTable($tableName)
	{
		$safeTable             = Table::validateIdentifier($tableName);
		$this->tableObj        = $this->conn->initTable();
		$this->tableName       = $safeTable;
		$this->fields          = $this->tableObj->desc($safeTable);
		$this->validFieldNames = array_keys($this->fields);
		return $this;
	}

	public function forSelect(string $key, string $fieldDisplay, bool $showKey=false, $orderBy=[], $where=[], $toJSON=false)
	{
		$key          = Table::validateIdentifier($key);
		$fieldDisplay = Table::validateIdentifier($fieldDisplay);
		if(!is_array($orderBy) || count($orderBy) === 0) {
			$orderBy = [$fieldDisplay.' ASC'];
		}

		$rows = $this->distinct(fields:[$key, $fieldDisplay], orderBy:$orderBy, where:$where);

		$list = [];
		foreach($rows as $row) {
			$list[$row[$key]] = ($showKey === true)
				? '['.$row[$key].'] '.$row[$fieldDisplay]
				: $row[$fieldDisplay];
		}

		return ($toJSON === true) ? json_encode($list) : $list;
	}


	public function distinct($fields, $count=100, $valuesOnly=true, $orderBy=[], $where=[])
	{
		return $this->page(fields:$fields, distinct:true, page:1, count:$count, orderBy:$orderBy, where:$where, valuesOnly:$valuesOnly);
	}


	public function page(
		 int $page
		,int $count=100
		,array $orderBy=[]
		,$where=[]
		,array $fields=[]
		,bool $dataOnly=true
		,$distinct=false
		,$valuesOnly=false
	) {
		$page  = max(1, $page);
		$count = max(1, min(100, $count));

		if(!is_array($where)) {
			throw new \InvalidArgumentException(__CLASS__.'::'.__FUNCTION__.' - where must be an array of SQL fragments.');
		}

		$safeTable = Table::validateIdentifier($this->tableName);
		$orderBySQL = [];
		foreach($orderBy as $entry) {
			$orderBySQL[] = $this->orderBySql($entry);
		}

		$whereSQL  = [];
		$sqlParams = [];
		foreach($where as $sql => $params) {
			if(!is_array($params)) {
				throw new \InvalidArgumentException(__CLASS__.'::'.__FUNCTION__.' - where parameters must be an array.');
			}
			$whereSQL[] = Table::validateSqlFragment($sql);
			$sqlParams += $params;
		}

		$countSql = 'SELECT COUNT(1) AS `totalRecords` FROM `'.$safeTable.'`';
		if(count($whereSQL) > 0) {
			$countSql .= ' WHERE '.implode(' AND ', $whereSQL);
		}

		try {
			$stmt = $this->conn->pdo->prepare($countSql);
			$stmt->execute($sqlParams);
			$totalRecords = (int)$stmt->fetchColumn();
		}
		catch(\PDOException $e) {
			error_log($e->getMessage());
			throw new \RuntimeException('Database error');
		}

		if($totalRecords <= 0 && $valuesOnly === true) {
			return [];
		}
		if($totalRecords <= 0) {
			return $this->emptyPage($page, $count);
		}

		$fieldNames = $fields;
		if(count($fields) > 0) {
			$fieldsSQL = [];
			foreach($fields as $field) {
				if(!in_array($field, $this->validFieldNames)) {
					$message = 'The field ['.$field.'] is invalid for table ['.$this->tableName.'].  Valid fields: ['.implode(', ', $this->validFieldNames).']';
					throw new \InvalidArgumentException($message);
				}
				$safeField = Table::validateIdentifier($field);
				$fieldsSQL[] = '`'.$safeTable.'`.`'.$safeField.'`';
			}
		}
		else {
			$fieldsSQL = ['`'.$safeTable.'`.*'];
		}

		$sql = 'SELECT '.(($distinct === true) ? 'DISTINCT ' : '').implode(', ', $fieldsSQL).' FROM `'.$safeTable.'`';
		if(count($whereSQL) > 0) {
			$sql .= ' WHERE '.implode(' AND ', $whereSQL);
		}
		if(count($orderBySQL) > 0) {
			$sql .= ' ORDER BY '.implode(', ', $orderBySQL);
		}
		$sql .= ' LIMIT :count OFFSET :offset';

		try {
			$stmt = $this->conn->pdo->prepare($sql);
			foreach($sqlParams as $key => $paramValue) {
				$stmt->bindValue($key, $paramValue);
			}
			$stmt->bindValue(':count', $count, PDO::PARAM_INT);
			$stmt->bindValue(':offset', ($page - 1) * $count, PDO::PARAM_INT);
			$stmt->execute();
			$rowsRaw = $stmt->fetchAll(PDO::FETCH_ASSOC);
		}
		catch(\PDOException $e) {
			error_log($e->getMessage());
			throw new \RuntimeException('Database error');
		}

		if($valuesOnly === true) {
			return $rowsRaw;
		}

		$columns = (count($rowsRaw) > 0) ? array_keys($rowsRaw[0]) : [];
		$lengthsByField = [];
		foreach($rowsRaw as $rowRaw) {
			foreach($rowRaw as $field => $value) {
				$length = ($value === null) ? 0 : strlen((string)$value);
				if(!isset($lengthsByField[$field]) || $length > $lengthsByField[$field]) {
					$lengthsByField[$field] = $length;
				}
			}
		}

		$labelsRawByField = [];
		$fieldsByLabelRaw = [];
		foreach($columns as $field) {
			$label = ucwords(implode(' ', explode('_', $field)));
			$labelsRawByField[$field] = $label;
			$fieldsByLabelRaw[$label] = $field;
		}

		$rows = [];
		$labelsByField = [];
		$fieldsByLabel = [];
		foreach($rowsRaw as $rowRaw) {
			$row = $this->conn->initRow(tableConfig:$this->tableConfig);
			$row->fromTable($this->tableName, $fieldNames)->populate($rowRaw)->applyFieldOverrides();
			if(count($labelsByField) === 0) {
				foreach($row->fields() as $column => $field) {
					$labelsByField[$column] = $field->label;
					$fieldsByLabel[$field->label] = $column;
				}
			}
			if($dataOnly === true) {
				$rowData = [];
				foreach($row->fields() as $column => $field) {
					$rowData[$column] = $field->value;
				}
				$rows[] = $rowData;
			}
			else {
				$rows[] = $row;
			}
		}

		$totalPages = (int)ceil($totalRecords / $count);
		return (object)[
			 'page'                => $page
			,'count'               => $count
			,'total_records'       => $totalRecords
			,'total_pages'         => $totalPages
			,'row_count'           => count($rows)
			,'row_total'           => $totalRecords
			,'has_next'            => ($page < $totalPages)
			,'has_prev'            => ($page > 1)
			,'fields'              => $columns
			,'labels_by_field'     => $labelsByField
			,'labelsRaw_by_field'  => $labelsRawByField
			,'fields_by_label'     => $fieldsByLabel
			,'fields_by_labelRaw'  => $fieldsByLabelRaw
			,'lengths_by_field'    => $lengthsByField
			,'table_data'          => $rows
			,'table_dataRaw'       => $rowsRaw
			,'table_header_data'   => []
		];
	}

	private function emptyPage(int $page, int $count)
	{
		return (object)[
			 'page'                => $page
			,'count'               => $count
			,'total_records'       => 0
			,'total_pages'         => 0
			,'row_count'           => 0
			,'row_total'           => 0
			,'has_next'            => false
			,'has_prev'            => false
			,'fields'              => []
			,'labels_by_field'     => []
			,'labelsRaw_by_field'  => []
			,'fields_by_label'     => []
			,'fields_by_labelRaw'  => []
			,'lengths_by_field'    => []
			,'table_data'          => []
			,'table_dataRaw'       => []
			,'table_header_data'   => []
		];
	}

	private function orderBySql($entry)
	{
		$entry = trim((string)$entry);
		if(!preg_match('/^([A-Za-z_][A-Za-z0-9_]{0,63})(?:\s+(ASC|DESC))?$/i', $entry, $match)) {
			throw new \InvalidArgumentException(__CLASS__.'::'.__FUNCTION__.' - orderBy entry is invalid.');
		}

		$column = Table::validateIdentifier($match[1]);
		if(!in_array($column, $this->validFieldNames)) {
			throw new \InvalidArgumentException(__CLASS__.'::'.__FUNCTION__.' - The field ['.$column.'] is invalid for table ['.$this->tableName.'].');
		}

		if(!isset($match[2])) {
			return '`'.$column.'`';
		}
		return '`'.$column.'` '.strtoupper($match[2]);
	}
}
