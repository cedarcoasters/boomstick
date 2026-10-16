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

class TableSQLite extends Table
{
	public function desc(string $table, array $fieldSet=[], bool $print=false)
	{
		$table = self::validateIdentifier($table);
		$stmt = $this->conn->pdo->prepare('PRAGMA table_info('.$table.')');
		$stmt->execute();
		$rows = $stmt->fetchAll();
		$desc = [];
		foreach($rows as $row) {
			$fieldName = $row['name'];

			if(count($fieldSet) > 0 && !in_array($fieldName, $fieldSet)) {
				continue;
			}

			$type = strtolower((string)$row['type']);
			if($type === 'integer') {
				$type = 'int';
			}
			$field = $this->makeField(
				 $fieldName
				,$type
				,$row['dflt_value']
				,false
				,(bool)$row['pk']
			);
			$desc[$field->name] = $field;
		}

		return $this->finishDesc($desc, $print);
	}
}
