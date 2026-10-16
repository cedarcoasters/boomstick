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

class TableMySQL extends Table
{
	public function desc(string $table, array $fieldSet=[], bool $print=false)
	{
		$table = self::validateIdentifier($table);
		$stmt = $this->conn->pdo->prepare('SHOW FULL COLUMNS FROM `'.$table.'`');
		$stmt->execute();
		$rows = $stmt->fetchAll();
		$desc = [];
		foreach($rows as $row) {

			if(count($fieldSet) > 0 && !in_array($row['Field'], $fieldSet)) {
				continue;
			}

			$extra = strtolower((string)$row['Extra']);
			$immutable = false;
			if(
				$row['Type'] === 'timestamp'
				&& (
					preg_match('/^default_generated\son\supdate/', $extra)
					|| preg_match('/^on update/', $extra)
				)
			) {
				$immutable = true;
			}

			$hidden = ($row['Key'] === 'PRI');

			$type = $row['Type'];
			if(!empty($row['Comment'])) {
				$overrides = json_decode($row['Comment']);
				if(json_last_error() === JSON_ERROR_NONE && is_object($overrides) && isset($overrides->type)) {
					$type = $overrides->type;
				}
			}

			$field = $this->makeField($row['Field'], $type, $row['Default'], $immutable, $hidden);
			$desc[$field->name] = $field;
		}

		return $this->finishDesc($desc, $print);
	}
}
